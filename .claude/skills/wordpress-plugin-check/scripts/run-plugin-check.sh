#!/usr/bin/env bash
# Run the real Plugin Check (PCP) through WP-CLI and write a JSON report.
# Usage: run-plugin-check.sh <plugin-dir-or-slug> [extra "wp plugin check" flags...]
# Env:   WP_PATH=/path/to/wordpress   (optional, passed as --path)
#        PCP_REPORT=pcp-report.json   (optional output file)
set -u

target="${1:-}"
if [ -z "$target" ]; then
	echo "Usage: $0 <plugin-dir-or-slug> [wp plugin check flags]" >&2
	exit 2
fi
shift

report="${PCP_REPORT:-pcp-report.json}"
wp_args=()
[ -n "${WP_PATH:-}" ] && wp_args+=("--path=$WP_PATH")
[ "$(id -u)" = "0" ] && wp_args+=("--allow-root")

no_site() {
	cat >&2 <<MSG
Plugin Check cannot run here: $1

Options:
  1. Point at an existing dev site:   WP_PATH=/path/to/wordpress $0 $target
  2. Throwaway site with Docker:      npx @wordpress/env start
                                      npx @wordpress/env run cli wp plugin install plugin-check --activate
                                      npx @wordpress/env run cli wp plugin check <slug> --format=json
  3. Throwaway site without Docker:   npx @wp-playground/cli server --auto-mount
  4. Heuristic fallback (no WP):      python3 "$(dirname "$0")/prescan.py" "$target"
MSG
	exit 3
}

command -v wp >/dev/null 2>&1 || no_site "WP-CLI (wp) is not installed."
wp "${wp_args[@]}" core is-installed >/dev/null 2>&1 || no_site "no installed WordPress site found (set WP_PATH)."

if ! wp "${wp_args[@]}" plugin is-active plugin-check >/dev/null 2>&1; then
	echo "Installing and activating plugin-check..." >&2
	wp "${wp_args[@]}" plugin install plugin-check --activate >&2 || no_site "could not install the plugin-check plugin."
fi

# A directory is passed as an absolute path so WP-CLI does not treat it as a slug.
[ -d "$target" ] && target="$(cd "$target" && pwd)"

# Runtime checks need cli.php loaded before WordPress.
require=()
pcp_cli="$(wp "${wp_args[@]}" plugin path plugin-check --dir 2>/dev/null)/cli.php"
[ -f "$pcp_cli" ] && require+=("--require=$pcp_cli")

wp "${wp_args[@]}" "${require[@]}" plugin check "$target" \
	--format=json \
	--fields=file,line,column,type,severity,code,message \
	"$@" > "$report"
status=$?

echo "Report written to $report (wp exit code $status)" >&2
python3 - "$report" <<'PY'
import collections, json, re, sys
raw = open(sys.argv[1], encoding="utf-8", errors="replace").read()
rows = []
# With file-grouped output WP-CLI prints "FILE: x" lines followed by one JSON array per file.
current = ""
for line in raw.splitlines():
    m = re.match(r"FILE:\s*(.+)", line)
    if m:
        current = m.group(1).strip()
        continue
    line = line.strip()
    if line.startswith("["):
        try:
            for r in json.loads(line):
                r.setdefault("file", current)
                rows.append(r)
        except ValueError:
            pass
by_type = collections.Counter(r.get("type", "?") for r in rows)
by_code = collections.Counter((r.get("type", "?"), r.get("code", "?")) for r in rows)
print("Totals:", dict(by_type) or "no findings")
for (t, c), n in by_code.most_common(40):
    print(f"{n:5d}  {t:8s} {c}")
PY
exit $status
