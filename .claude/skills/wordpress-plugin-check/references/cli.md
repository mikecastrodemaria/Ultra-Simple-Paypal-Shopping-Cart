# Running Plugin Check

Do not run it on a production site: runtime checks activate the plugin in a temporary environment.

## Install

```bash
wp plugin install plugin-check --activate
```

Or WP Admin: Plugins > Add New > "Plugin Check (PCP)", then Tools > Plugin Check.

## Commands

```bash
wp plugin check my-plugin                                   # installed plugin, by slug
wp plugin check /abs/path/to/my-plugin                      # any directory
wp plugin check https://example.com/my-plugin.zip           # a zip URL
wp plugin list-checks --format=json
wp plugin list-check-categories
```

## Flags

| Flag | Use |
| --- | --- |
| `--checks=a,b` | Only these check slugs. |
| `--exclude-checks=a,b` | Skip these check slugs. |
| `--categories=security,plugin_repo` | Limit to categories: `general`, `plugin_repo`, `security`, `performance`, `accessibility`. |
| `--ignore-codes=x,y` | Drop specific result codes (not check slugs). |
| `--format=` | `table`, `csv`, `json`, `ctrf`, and `strict-*` variants. `json` for parsing. |
| `--fields=file,line,column,type,severity,code,message` | Choose columns. |
| `--ignore-warnings` / `--ignore-errors` | Filter by type. |
| `--severity=`, `--error-severity=`, `--warning-severity=` | Minimum severity shown. |
| `--include-low-severity-errors` / `-warnings` | Show below threshold results as the other type. |
| `--exclude-directories=a,b` / `--exclude-files=a,b` | Extra exclusions. `.git`, `vendor`, `vendor_prefixed`, `vendor-prefixed`, `node_modules` are excluded by default. |
| `--use-pcpignore` | Apply a `.pcpignore` at the plugin root. Local and CI only; WordPress.org ignores it. |
| `--include-experimental` | Experimental checks. |
| `--slug=` | Override the slug (for text domain and trademark checks when the folder name differs). |
| `--mode=new\|update` | `new` (default) for a first submission, `update` for a plugin already hosted. |
| `--require=./wp-content/plugins/plugin-check/cli.php` | WP-CLI global flag needed to include runtime checks. |
| `--ai`, `--ai-model=` | AI based false positive analysis (WordPress 7.0+, active AI connector). |

A good first run:

```bash
wp plugin check my-plugin --format=json \
  --fields=file,line,column,type,severity,code,message > pcp-report.json
```

Then the triage view:

```bash
wp plugin check my-plugin --format=csv --fields=code,type,severity | sort | uniq -c | sort -rn
```

## .pcpignore

One path per line, anchored at the plugin root, `#` for comments, trailing slash for directories,
`*` and `?` wildcards:

```
tests/
build/
*.map
```

## No WordPress site at hand

Any of these gives a throwaway site in a couple of minutes:

```bash
npx @wordpress/env start                                    # needs Docker; reads .wp-env.json
npx @wordpress/env run cli wp plugin install plugin-check --activate
npx @wordpress/env run cli wp plugin check <slug> --format=json
```

```bash
npx @wp-playground/cli server --auto-mount                  # no Docker, WordPress Playground
```

`.wp-env.json` for a plugin repository:

```json
{
  "plugins": [ ".", "https://downloads.wordpress.org/plugin/plugin-check.latest-stable.zip" ]
}
```

If none of that is possible, use `scripts/prescan.py` and state that the result is heuristic.

## CI

The official GitHub Action:

```yaml
name: Plugin Check
on: [push, pull_request]
jobs:
  check:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: wordpress/plugin-check-action@v1
        with:
          categories: |
            security
            plugin_repo
```

Useful inputs: `build-dir`, `checks`, `exclude-checks`, `categories`, `exclude-directories`,
`exclude-files`, `ignore-codes`, `ignore-warnings`, `ignore-errors`, `include-experimental`,
`severity`, `slug`, `wp-version`.

## PHPCS only

The static sniffs can run without WordPress, using the rulesets from the plugin-check repository
(`phpcs-rulesets/plugin-review.xml`, which includes `plugin-check.ruleset.xml`):

```bash
composer require --dev wp-coding-standards/wpcs phpcompatibility/phpcompatibility-wp dealerdirect/phpcodesniffer-composer-installer
vendor/bin/phpcs --standard=/path/to/plugin-check/phpcs-rulesets/plugin-review.xml --extensions=php .
```

The custom `PluginCheck.*` sniffs live in the plugin-check repository (`phpcs-sniffs/`) and need
`--runtime-set installed_paths` to point at them. This covers `plugin_review_phpcs`, `late_escaping`,
`direct_db` and friends, but none of the file, header, readme or runtime checks.
