#!/usr/bin/env python3
"""Heuristic static prescan approximating common Plugin Check (PCP) findings.

This is NOT Plugin Check. It is a regex based approximation for environments where no WordPress
site is available. It has no PHP tokenizer: expect false positives and misses, and confirm every
finding by reading the code. Codes mirror PCP check slugs / PHPCS sniff names where possible.

Usage:
    prescan.py <plugin-dir> [--json] [--max-per-code N]
"""
import argparse
import collections
import json
import os
import re
import sys

SKIP_DIRS = {".git", ".svn", "vendor", "vendor_prefixed", "vendor-prefixed", "node_modules"}

ESCAPERS = (
    r"esc_html(?:__|_e|_x)?|esc_attr(?:__|_e|_x)?|esc_url(?:_raw)?|esc_textarea|esc_js|esc_xml|"
    r"wp_kses(?:_post|_data)?|absint|intval|floatval|number_format(?:_i18n)?|wp_json_encode|"
    r"sanitize_html_class|sanitize_key|selected|checked|disabled|readonly|wp_nonce_field|"
    r"get_submit_button|esc_sql|count|wp_create_nonce|checked|wp_get_attachment_image|"
    r"get_avatar|paginate_links|get_block_wrapper_attributes|wp_nonce_url|admin_url|home_url|site_url|plugins_url"
)
SANITIZERS = (
    r"sanitize_\w+|absint|intval|floatval|esc_url_raw|wp_kses\w*|wp_verify_nonce|isset|empty|"
    r"array_key_exists|rest_sanitize_boolean|wp_unslash|filter_var|is_numeric|check_admin_referer|"
    r"check_ajax_referer|unset|\(int\)|\(float\)|\(bool\)|array_map"
)

# (code, type, regex, message)
LINE_RULES = [
    ("Generic.PHP.ForbiddenFunctions", "ERROR",
     r"(?<![\w>:$])(eval|create_function|passthru|proc_open|move_uploaded_file|str_rot13)\s*\(",
     "Forbidden function {0}()."),
    ("Generic.PHP.BacktickOperator", "ERROR", r"=\s*`[^`]+`\s*;", "Backtick shell execution."),
    ("Generic.PHP.DiscourageGoto", "ERROR", r"^\s*goto\s+\w+\s*;", "goto is not allowed."),
    ("PluginCheck.CodeAnalysis.Heredoc", "ERROR", r"<<<\s*['\"]?\w+['\"]?\s*$", "Heredoc / nowdoc is not allowed."),
    ("Generic.PHP.DisallowShortOpenTag", "ERROR", r"<\?(?!php|xml|=)", "PHP short open tag."),
    ("WordPress.DB.RestrictedFunctions", "ERROR", r"(?<![\w>:$])(mysqli?_\w+)\s*\(|new\s+(mysqli|PDO)\b",
     "Direct database driver call. Use $wpdb."),
    ("WordPress.WP.AlternativeFunctions", "ERROR",
     r"(?<![\w>:$])(curl_init|curl_exec|parse_url|strip_tags|rand|mt_rand|unlink|fopen|fwrite|fclose|fread|mkdir|rmdir|chmod|rename)\s*\(",
     "{0}() has a WordPress alternative."),
    ("WordPress.DateTime.RestrictedFunctions", "ERROR", r"(?<![\w>:$])(date|date_default_timezone_set)\s*\(",
     "{0}() is restricted. Use gmdate() or wp_date()."),
    ("WordPress.Security.SafeRedirect", "ERROR", r"(?<![\w>:$])wp_redirect\s*\(", "Use wp_safe_redirect()."),
    ("WordPress.Security.PluginMenuSlug", "ERROR",
     r"add_(?:menu|submenu|options|management|theme|plugins|users|dashboard)_page\s*\([^;]*__FILE__",
     "__FILE__ used as menu slug discloses the path."),
    ("WordPress.PHP.DevelopmentFunctions", "WARNING",
     r"(?<![\w>:$])(error_log|var_dump|var_export|print_r|debug_backtrace|trigger_error|phpinfo|error_reporting)\s*\(",
     "Development function {0}()."),
    ("Squiz.PHP.DiscouragedFunctions", "WARNING", r"(?<![\w>:$])(set_time_limit|ini_set|ini_alter|dl)\s*\(",
     "{0}() is discouraged."),
    ("WordPress.PHP.DiscouragedPHPFunctions", "WARNING",
     r"(?<![\w>:$])(unserialize|serialize|base64_decode|base64_encode|shell_exec|exec|system|popen)\s*\(",
     "{0}() is discouraged."),
    ("WordPress.PHP.DontExtract", "WARNING", r"(?<![\w>:$])extract\s*\(", "extract() is discouraged."),
    ("WordPress.WP.DiscouragedFunctions", "WARNING", r"(?<![\w>:$])(query_posts|wp_reset_query)\s*\(",
     "{0}() is discouraged."),
    ("PluginCheck.CodeAnalysis.Localhost", "ERROR", r"https?://(localhost|127\.0\.0\.1)\b", "Localhost URL."),
    ("PluginCheck.CodeAnalysis.Offloading", "ERROR",
     r"https?://[\w.-]*(googleapis\.com|gstatic\.com|cdnjs\.cloudflare\.com|jsdelivr\.net|unpkg\.com|bootstrapcdn\.com|code\.jquery\.com|cdn\.[\w-]+\.\w+)[^\s'\"]*\.(?:js|css|woff2?|ttf)|fonts\.googleapis\.com",
     "Remote asset. Bundle it in the plugin."),
    ("WordPress.WP.EnqueuedResources", "ERROR", r"<script[^>]+src\s*=|<link[^>]+rel\s*=\s*[\\'\"]*stylesheet",
     "Script or stylesheet printed directly. Enqueue it."),
    ("plugin_updater_detected", "ERROR",
     r"pre_set_site_transient_update_plugins|plugin-update-checker|Puc_v\d|auto_update_plugin|^\s*\*?\s*Update URI\s*:",
     "Custom updater or update routine alteration."),
    ("no_unfiltered_uploads", "ERROR", r"ALLOW_UNFILTERED_UPLOADS", "ALLOW_UNFILTERED_UPLOADS is not allowed."),
    ("plugin_content", "WARNING", r"reviews/?\?filter=5", "Link soliciting 5 star reviews."),
    ("PluginCheck.CodeAnalysis.ShortURL", "WARNING", r"https?://(bit\.ly|goo\.gl|tinyurl\.com|t\.co|ow\.ly)/", "Short URL."),
    ("load_plugin_textdomain", "WARNING", r"(?<![\w>:$])load_plugin_textdomain\s*\(",
     "load_plugin_textdomain() is unnecessary for WordPress.org plugins since WP 4.6."),
    ("PluginCheck.CodeAnalysis.SettingSanitization", "ERROR", r"register_setting\s*\(\s*[^,()]+,\s*[^,()]+\)",
     "register_setting() without sanitize callback."),
    ("WordPress.WP.EnqueuedResourceParameters", "WARNING",
     r"wp_(?:enqueue|register)_(?:script|style)\s*\(\s*[^,()]+,\s*[^,;]+(?:\([^)]*\))?\s*\)\s*;",
     "Enqueue without dependencies/version (and footer argument for scripts)."),
    ("WordPress.WP.I18n.NonSingularStringLiteralDomain", "ERROR",
     r"(?<![\w>:$])(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\s*\(\s*(['\"])(?:\\.|(?!\1).)*\1\s*,\s*[$A-Z_]\w*\s*\)",
     "Text domain must be a string literal."),
    ("WordPress.WP.I18n.NonSingularStringLiteralText", "ERROR",
     r"(?<![\w>:$])(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\s*\(\s*\$",
     "Translatable text must be a string literal."),
    ("WordPress.WP.I18n.MissingArgDomain", "ERROR",
     r"(?<![\w>:$])(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\s*\(\s*(['\"])(?:\\.|(?!\1).)*\1\s*\)",
     "Missing text domain."),
]
LINE_RULES = [(c, t, re.compile(r), m) for c, t, r, m in LINE_RULES]

SUPERGLOBAL = re.compile(r"\$_(POST|GET|REQUEST|COOKIE|SERVER|FILES)\s*\[")
SANITIZED_CALL = re.compile(r"(?:%s)\s*\(?[^;]*\$_(?:POST|GET|REQUEST|COOKIE|SERVER|FILES)" % SANITIZERS)
ECHO = re.compile(r"(?:^|[\s;{}>])(?:echo|print)\b\s*(.*)|<\?=\s*(.*)")
UNSAFE_PRINT = re.compile(r"(?<![\w>:$])(_e|_ex)\s*\(")
VAR_OR_CALL = re.compile(r"\$\w+(?:\s*(?:->|\[)[^,;.]*)?|\b([a-zA-Z_]\w*)\s*\(")
SQL_CALL = re.compile(r"\$wpdb\s*->\s*(query|get_results|get_row|get_var|get_col)\s*\(")
SQL_KEYWORD = re.compile(r"\b(SELECT|INSERT|UPDATE|DELETE|REPLACE|DROP|ALTER|CREATE|TRUNCATE)\b", re.I)
NONCE = re.compile(r"wp_verify_nonce|check_admin_referer|check_ajax_referer")
HEADER_FIELD = r"^[ \t/*#@]*%s:[ \t]*(.+?)[ \t]*(?:\*/)?$"


def strip_comment(line):
    stripped = line.lstrip()
    if stripped.startswith(("//", "#", "*", "/*")):
        return ""
    return line


def read_statement(lines, start, first, limit=600):
    """Return the echo expression with string literals blanked, read up to the terminating `;` or `?>`.

    Quotes are tracked across lines, so a `;` or a `$` inside a long literal (inline JS, HTML) is ignored.
    """
    out, quote, n = [], None, 0
    text = first
    row = start
    while True:
        i = 0
        while i < len(text):
            ch = text[i]
            if quote:
                if ch == "\\":
                    i += 2
                    continue
                if ch == quote:
                    quote = None
                    out.append("''")
                elif quote == '"' and ch == "$" and text[i + 1:i + 2].isalpha():
                    out.append(" $interpolated ")  # variable interpolated in a double quoted string
                i += 1
                continue
            if ch in "'\"":
                quote = ch
            elif ch == ";" or text.startswith("?>", i):
                return "".join(out)
            else:
                out.append(ch)
            i += 1
        out.append(" ")
        n += 1
        if row >= len(lines) or n > limit:
            return "".join(out)
        text = lines[row]
        row += 1


ESCAPER_CALL = re.compile(r"\b(?:%s)\s*\($" % ESCAPERS)


def unescaped_echo(expr):
    """Return a short reason if an echo expression (literals already blanked) is not visibly escaped."""
    # Drop every call to an escaping function together with its balanced arguments.
    out, i = [], 0
    while i < len(expr):
        if expr[i] == "(" and ESCAPER_CALL.search(expr[:i + 1]):
            depth, j = 0, i
            while j < len(expr):
                depth += expr[j] == "("
                depth -= expr[j] == ")"
                if depth == 0:
                    break
                j += 1
            name = ESCAPER_CALL.search(expr[:i + 1])
            del out[len(out) - (i - name.start()):]
            out.append("''")
            i = j + 1
            continue
        out.append(expr[i])
        i += 1
    rest = "".join(out)
    m = re.search(r"\$\w+|\b(?!echo\b|print\b|isset\b|empty\b|array\b)[a-zA-Z_]\w*\s*\(", rest)
    return m.group(0).strip() if m else None


def scan_php(path, rel, add):
    try:
        text = open(path, encoding="utf-8", errors="replace").read()
    except OSError:
        return
    lines = text.splitlines()
    # Generated files: translation caches and block asset manifests are not hand written code.
    if rel.endswith((".l10n.php", ".asset.php")):
        return

    if len(lines) and max((len(l) for l in lines), default=0) > 5000 and len(lines) < 10:
        add("minified_files", "ERROR", rel, 1, "PHP file looks minified.")
    if re.search(r"ionCube|SourceGuardian|Zend Guard|sg_load\s*\(|zend_loader", text):
        add("obfuscated_code_detected", "ERROR", rel, 1, "Possible obfuscated or encoded PHP.")

    base = os.path.basename(rel)
    has_logic = re.search(r"^\s*(?:add_action|add_filter|echo|\$\w+\s*=|require|include|if\s*\()", text, re.M)
    guard = re.search(r"defined\s*\(\s*['\"](ABSPATH|WPINC|WP_UNINSTALL_PLUGIN)['\"]\s*\)", text)
    if base == "uninstall.php":
        if "WP_UNINSTALL_PLUGIN" not in text:
            add("plugin_uninstall", "ERROR", rel, 1, "uninstall.php without WP_UNINSTALL_PLUGIN guard.")
    elif has_logic and not guard and text.strip() not in ("<?php", "<?php // Silence is golden."):
        if len(re.sub(r"<\?php|//.*|\s", "", text)) > 0:
            add("direct_file_access", "ERROR", rel, 1, "No ABSPATH guard.")

    file_has_nonce = bool(NONCE.search(text))
    nonce_reported = False
    skip_until = 0
    in_block_comment = False
    for i, raw in enumerate(lines, 1):
        if in_block_comment:
            if "*/" in raw:
                in_block_comment = False
            continue
        if raw.lstrip().startswith("/*") and "*/" not in raw:
            in_block_comment = True
            continue
        line = strip_comment(raw)
        if not line.strip():
            continue
        if "phpcs:ignore" in raw or (i > 1 and "phpcs:ignore" in lines[i - 2]):
            continue

        for code, typ, rx, msg in LINE_RULES:
            m = rx.search(line)
            if m:
                name = next((g for g in m.groups() if g), "") if m.groups() else ""
                add(code, typ, rel, i, msg.format(name))

        if SUPERGLOBAL.search(line):
            kind = SUPERGLOBAL.search(line).group(1)
            if not SANITIZED_CALL.search(line):
                add("WordPress.Security.ValidatedSanitizedInput", "WARNING", rel, i,
                    "$_%s read without visible unslash/sanitize." % kind)
            if kind in ("POST", "GET", "REQUEST") and not file_has_nonce and not nonce_reported:
                nonce_reported = True
                add("WordPress.Security.NonceVerification", "WARNING", rel, i,
                    "File reads $_%s and contains no nonce verification." % kind)

        m = ECHO.search(line)
        # "&lt;?php echo" is documentation shown as text, not PHP.
        if m and "&lt;?" not in line and i > skip_until:
            expr = m.group(1) if m.group(1) is not None else m.group(2)
            reason = unescaped_echo(read_statement(lines, i, expr))
            if reason:
                add("WordPress.Security.EscapeOutput.OutputNotEscaped", "ERROR", rel, i,
                    "Output not escaped at echo (%s)." % reason[:40])
        m = UNSAFE_PRINT.search(line)
        if m:
            add("WordPress.Security.EscapeOutput.UnsafePrintingFunction", "ERROR", rel, i,
                "%s() prints unescaped. Use esc_html_e() or esc_attr_e()." % m.group(1))

        m = SQL_CALL.search(line)
        if m:
            stmt = line
            j = i
            while ";" not in stmt and j < len(lines) and j - i < 15:
                stmt += " " + lines[j].strip()
                j += 1
            add("WordPress.DB.DirectDatabaseQuery", "WARNING", rel, i, "Direct database call $wpdb->%s()." % m.group(1))
            if "prepare" not in stmt and (re.search(r"\"[^\"]*\$(?!wpdb->(?:prefix|\w+)\b)", stmt)
                                          or re.search(r"['\"]\s*\.\s*\$(?!wpdb)", stmt)
                                          or re.search(r"\(\s*\$(?!wpdb)\w+\s*\)", stmt)):
                add("WordPress.DB.PreparedSQL.NotPrepared", "ERROR", rel, i,
                    "Query with variables and no $wpdb->prepare().")
        elif SQL_KEYWORD.search(line) and re.search(r"\"[^\"]*\b(?:FROM|INTO|UPDATE|WHERE)\b[^\"]*\{?\$(?!wpdb)", line):
            add("WordPress.DB.PreparedSQL.InterpolatedNotPrepared", "WARNING", rel, i,
                "SQL string with interpolated variable.")


def header_value(text, field):
    m = re.search(HEADER_FIELD % re.escape(field), text, re.M | re.I)
    return m.group(1).strip() if m else None


def scan_metadata(root, php_files, add):
    main, main_text = None, ""
    for path in php_files:
        if os.path.dirname(os.path.relpath(path, root)) != "":
            continue
        head = open(path, encoding="utf-8", errors="replace").read(8192)
        if header_value(head, "Plugin Name"):
            main, main_text = os.path.relpath(path, root), head
            break
    if not main:
        add("plugin_header_fields", "ERROR", ".", 0, "No main plugin file with a 'Plugin Name' header found at the root.")
        return

    h = {f: header_value(main_text, f) for f in (
        "Plugin Name", "Version", "Description", "License", "Text Domain", "Requires at least",
        "Requires PHP", "Plugin URI", "Author URI", "Update URI", "Domain Path", "Tested up to")}
    folder = os.path.basename(os.path.abspath(root)).lower()
    # The checkout folder is often the repository name, not the WordPress.org slug.
    slug = h["Text Domain"] if h["Text Domain"] else folder
    if not h["Version"]:
        add("plugin_header_missing_plugin_version", "ERROR", main, 1, "Missing Version header.")
    elif not re.match(r"^\d+(\.\d+)*$", h["Version"]):
        add("plugin_header_invalid_plugin_version", "ERROR", main, 1, "Version '%s' should be digits and dots." % h["Version"])
    if not h["Description"]:
        add("plugin_header_missing_plugin_description", "ERROR", main, 1, "Missing Description header.")
    if not h["License"]:
        add("plugin_header_no_license", "ERROR", main, 1, "Missing License header.")
    elif not re.search(r"GPL|MIT|Apache|BSD|MPL|ISC|Unlicense|CC0|WTFPL|public domain", h["License"], re.I):
        add("plugin_header_invalid_license", "ERROR", main, 1, "License '%s' may not be GPL compatible." % h["License"])
    if not h["Requires at least"]:
        add("plugin_header_nonexistent_requires_wp", "WARNING", main, 1, "Missing 'Requires at least' header.")
    if not h["Requires PHP"]:
        add("plugin_header_requires_php", "WARNING", main, 1, "Missing 'Requires PHP' header (heuristic, recommended).")
    if h["Text Domain"] and re.search(r"[^a-z0-9-]", h["Text Domain"]):
        add("textdomain_invalid_format", "ERROR", main, 1, "Text Domain '%s' must be lowercase letters, digits, hyphens." % h["Text Domain"])
    if h["Text Domain"] and h["Text Domain"] != folder:
        add("textdomain_mismatch", "INFO", main, 1,
            "Text Domain '%s' differs from folder name '%s': it must equal the WordPress.org slug." % (h["Text Domain"], folder))
    if h["Update URI"]:
        add("plugin_header_restricted_fields", "ERROR", main, 1, "Update URI header is not allowed.")
    if h["Tested up to"]:
        add("plugin_header_tested_up_to_not_allowed", "WARNING", main, 1, "'Tested up to' belongs in readme.txt.")
    if h["Plugin URI"] and h["Author URI"] and h["Plugin URI"].rstrip("/") == h["Author URI"].rstrip("/"):
        add("plugin_header_same_plugin_author_uri", "WARNING", main, 1, "Plugin URI and Author URI are identical.")
    if h["Domain Path"] and not os.path.isdir(os.path.join(root, h["Domain Path"].strip("/"))):
        add("plugin_header_nonexistent_domain_path", "WARNING", main, 1, "Domain Path folder does not exist.")
    if re.search(r"^(wordpress|woocommerce|paypal|google|facebook|stripe|elementor|jetpack|yoast)\b", slug):
        add("trademarks", "ERROR", main, 1, "Slug '%s' starts with a trademarked term." % slug)

    readme = next((os.path.join(root, n) for n in os.listdir(root) if n.lower() == "readme.txt"), None)
    if not readme:
        add("no_plugin_readme", "ERROR", ".", 0, "No readme.txt at the plugin root.")
        return
    rel = os.path.relpath(readme, root)
    rt = open(readme, encoding="utf-8", errors="replace").read()
    head = rt.split("==", 4)[-1] if rt.count("==") < 4 else rt
    r = {f: header_value(rt, f) for f in ("Stable tag", "Tested up to", "License", "Tags", "Requires at least", "Contributors")}
    name = re.search(r"^===\s*(.+?)\s*===\s*$", rt, re.M)
    if not name:
        add("empty_plugin_name", "ERROR", rel, 1, "Missing '=== Plugin Name ===' line.")
    elif h["Plugin Name"] and name.group(1).strip().lower() != h["Plugin Name"].strip().lower():
        add("mismatched_plugin_name", "WARNING", rel, 1,
            "Readme name '%s' differs from header '%s'." % (name.group(1), h["Plugin Name"]))
    if not r["Stable tag"]:
        add("no_stable_tag", "ERROR", rel, 1, "Missing Stable tag.")
    elif r["Stable tag"].lower() == "trunk":
        add("trunk_stable_tag", "ERROR", rel, 1, "Stable tag must not be 'trunk'.")
    elif h["Version"] and r["Stable tag"] != h["Version"]:
        add("stable_tag_mismatch", "ERROR", rel, 1, "Stable tag %s differs from header Version %s." % (r["Stable tag"], h["Version"]))
    if not r["Tested up to"]:
        add("nonexistent_tested_upto_header", "ERROR", rel, 1, "Missing 'Tested up to'.")
    elif re.match(r"^\d+\.\d+\.\d+", r["Tested up to"]):
        add("invalid_tested_upto_minor", "WARNING", rel, 1, "'Tested up to' should be major.minor only (got %s)." % r["Tested up to"])
    else:
        add("outdated_tested_upto_header", "INFO", rel, 1,
            "Tested up to %s: confirm it is the current WordPress major release." % r["Tested up to"])
    if not r["License"]:
        add("no_license", "ERROR", rel, 1, "Missing License in readme.")
    elif h["License"] and re.sub(r"[^a-z0-9]", "", r["License"].lower())[:4] != re.sub(r"[^a-z0-9]", "", h["License"].lower())[:4]:
        add("license_mismatch", "WARNING", rel, 1, "Readme license '%s' vs header '%s'." % (r["License"], h["License"]))
    if r["Tags"] and len([t for t in r["Tags"].split(",") if t.strip()]) > 5:
        add("too_many_tags", "WARNING", rel, 1, "More than 5 tags.")
    if not r["Contributors"]:
        add("readme_invalid_contributors", "WARNING", rel, 1, "Missing Contributors.")
    m = re.search(r"^(?:[A-Za-z ]+:.*\n)+\s*\n(.+)$", rt, re.M)
    if m and len(m.group(1).strip()) > 150:
        add("trimmed_short_description", "WARNING", rel, 1, "Short description longer than 150 characters (%d)." % len(m.group(1).strip()))
    for ver, body in re.findall(r"^=\s*([\d.]+)\s*=\s*\n(.*?)(?=^=|\Z)", rt.split("== Upgrade Notice ==")[-1] if "== Upgrade Notice ==" in rt else "", re.M | re.S):
        if len(body.strip()) > 300:
            add("upgrade_notice_limit", "WARNING", rel, 1, "Upgrade notice for %s exceeds 300 characters." % ver)
    if h["Version"] and "== Changelog ==" in rt and h["Version"] not in rt.split("== Changelog ==")[-1]:
        add("changelog_missing_version", "WARNING", rel, 1, "No changelog entry for version %s (reviewer expectation)." % h["Version"])


def scan_files(root, add):
    php = []
    seen_lower = {}
    for dirpath, dirnames, filenames in os.walk(root):
        reldir = os.path.relpath(dirpath, root)
        for d in list(dirnames):
            rel = os.path.normpath(os.path.join(reldir, d))
            if d in (".git", ".svn", ".hg", ".bzr"):
                add("vcs_present", "WARNING", rel, 0, "VCS directory must not ship.")
            elif d in (".claude", ".cursor", ".aider", ".continue", ".windsurf", ".ai"):
                add("ai_instruction_directory", "WARNING", rel, 0, "AI tooling directory must not ship.")
            elif d == ".github":
                add("github_directory", "WARNING", rel, 0, ".github directory must not ship.")
            if d in SKIP_DIRS or d.startswith("."):
                dirnames.remove(d)
        for f in filenames:
            path = os.path.join(dirpath, f)
            rel = os.path.normpath(os.path.join(reldir, f))
            low = rel.lower()
            if low in seen_lower:
                add("case_sensitive_files", "ERROR", rel, 0, "Differs only by case from %s." % seen_lower[low])
            seen_lower[low] = rel
            ext = os.path.splitext(f)[1].lower()
            if f.startswith("."):
                add("hidden_files", "ERROR", rel, 0, "Hidden file must not ship.")
            elif ext in (".zip", ".gz", ".tgz", ".rar", ".tar", ".7z", ".bz2"):
                add("compressed_files", "ERROR", rel, 0, "Compressed file must not ship.")
            elif ext == ".phar":
                add("phar_files", "ERROR", rel, 0, "Phar file must not ship.")
            elif ext in (".exe", ".sh", ".bin", ".dmg", ".pkg", ".iso", ".o", ".obj", ".bat"):
                add("application_detected", "ERROR", rel, 0, "Application / script file must not ship.")
            elif ext == ".log":
                add("log_file", "WARNING", rel, 0, "Log file should not ship (reviewer expectation).")
            elif re.search(r"[^\w.\-/\\@+]", rel):
                add("badly_named_files", "ERROR", rel, 0, "File name contains spaces or special characters.")
            if ext == ".md" and reldir == "." and not re.match(
                    r"^(readme|changelog|license|licence|contributing|security|code_of_conduct|upgrade)\.md$", f, re.I):
                add("unexpected_markdown_file", "WARNING", rel, 0, "Unexpected markdown file in plugin root.")
            if ext == ".php":
                php.append(path)
    if os.path.isdir(os.path.join(root, "vendor")) and not os.path.isfile(os.path.join(root, "composer.json")):
        add("missing_composer_json_file", "WARNING", "vendor", 0, "vendor/ present without composer.json.")
    return sorted(php)


def main():
    ap = argparse.ArgumentParser(description=__doc__.split("\n")[0])
    ap.add_argument("plugin_dir")
    ap.add_argument("--json", action="store_true", help="JSON output")
    ap.add_argument("--max-per-code", type=int, default=8, help="lines shown per code in text mode (0 = all)")
    args = ap.parse_args()
    root = os.path.abspath(args.plugin_dir)
    if not os.path.isdir(root):
        sys.exit("Not a directory: %s" % root)

    findings = []

    def add(code, typ, file, line, message):
        findings.append({"file": file, "line": line, "type": typ, "code": code, "message": message})

    php_files = scan_files(root, add)
    scan_metadata(root, php_files, add)
    for path in php_files:
        scan_php(path, os.path.relpath(path, root), add)

    if args.json:
        json.dump({"tool": "prescan (heuristic, not Plugin Check)", "findings": findings}, sys.stdout, indent=1)
        print()
        return

    order = {"ERROR": 0, "WARNING": 1, "INFO": 2}
    totals = collections.Counter(f["type"] for f in findings)
    groups = collections.defaultdict(list)
    for f in findings:
        groups[(f["type"], f["code"])].append(f)
    print("Plugin Check PRESCAN (heuristic approximation, confirm each finding in the code)")
    print("Plugin: %s   PHP files: %d" % (root, len(php_files)))
    print("ERROR: %d   WARNING: %d   INFO: %d\n" % (totals["ERROR"], totals["WARNING"], totals["INFO"]))
    for (typ, code), items in sorted(groups.items(), key=lambda kv: (order.get(kv[0][0], 9), -len(kv[1]))):
        print("[%s] %s (%d)" % (typ, code, len(items)))
        shown = items if not args.max_per_code else items[:args.max_per_code]
        for f in shown:
            loc = f["file"] + (":%d" % f["line"] if f["line"] else "")
            print("    %s  %s" % (loc, f["message"]))
        if len(items) > len(shown):
            print("    ... %d more (use --max-per-code 0 or --json)" % (len(items) - len(shown)))
    if not findings:
        print("No findings. This does not replace a real Plugin Check run.")


if __name__ == "__main__":
    main()
