---
name: wordpress-plugin-check
description: Write, audit and fix WordPress plugin code so it passes the official Plugin Check (PCP) tool from WordPress.org (https://github.com/WordPress/plugin-check) and survives a Plugin Directory review. Use this skill whenever the work touches a WordPress plugin, even if Plugin Check is never named - adding or editing plugin PHP (shortcodes, admin pages, settings, AJAX or REST handlers, widgets, blocks, database queries), editing readme.txt or the plugin header, preparing a release or a WordPress.org submission, answering a review email from the Plugins Team, or interpreting and fixing a "wp plugin check" or Plugin Check admin screen report. Also triggers on French phrasing such as "verifier mon plugin", "conformite WordPress.org", "corriger les erreurs Plugin Check", "soumettre l'extension au repertoire".
---

# WordPress Plugin Check compliance

Plugin Check (PCP) is the tool the WordPress.org Plugins Team runs on every submission. It combines
PHP_CodeSniffer sniffs, regex based file checks and a few runtime checks. A plugin with `ERROR` results
is rejected or sent back; `WARNING` results are judged case by case. This skill makes code land clean
on the first pass instead of after three review emails.

Two things are true at once and both matter:

- PCP is a lint tool. Passing it does not prove the plugin is secure.
- Reviewers read the code too. Silencing a finding with `phpcs:ignore` instead of fixing it is the
  fastest way to get a submission bounced.

So the goal is always the real fix. A suppression is acceptable only when the finding is a genuine
false positive, and then it carries a comment that says why.

## Pick the mode

| Situation | What to do |
| --- | --- |
| Writing or editing plugin code | Apply the "Rules while writing code" section below as you write. No separate pass needed. |
| "Check / audit my plugin", release prep, submission prep | Run the audit workflow. |
| The user pastes a PCP report or a review email | Go straight to the fix workflow, grouped by result code. |

## Rules while writing code

These are the patterns behind most findings. Follow them by default so the audit has nothing to say.
Full examples with before/after code are in `references/php-patterns.md`; read it the first time you
touch output, input, SQL or assets in a session.

1. **Guard every PHP file** that is not purely a class or function declaration:
   `if ( ! defined( 'ABSPATH' ) ) { exit; }` right after the header comment.
2. **Escape late, at the point of output.** Every `echo`, `print`, `printf`, `_e` style call gets an
   escaping function chosen for the context: `esc_html`, `esc_attr`, `esc_url`, `esc_textarea`,
   `esc_js`, `wp_kses_post`, `wp_kses`. Use `esc_html_e` / `esc_html__` rather than `_e` / `__` when
   printing. Escaping a variable ten lines earlier does not count, the sniff only sees the output call.
3. **Sanitize and unslash every superglobal on read**, and check it exists first:
   `isset( $_POST['x'] ) ? sanitize_text_field( wp_unslash( $_POST['x'] ) ) : ''`.
4. **Verify a nonce and a capability** before acting on `$_GET` / `$_POST` / `$_REQUEST`:
   `check_admin_referer`, `check_ajax_referer` or `wp_verify_nonce`, plus `current_user_can`.
5. **Prepare SQL.** Any query containing a variable goes through `$wpdb->prepare()` with `%d`, `%s`,
   `%f` and `%i` (identifiers, WP 6.2+) placeholders. Prefer `$wpdb->insert/update/delete` and the
   WordPress APIs (options, post meta, `WP_Query`) over raw queries.
6. **Prefix everything global** with a unique prefix of at least 4 characters: functions, classes,
   constants, options, transients, hooks, AJAX actions, shortcodes when practical, script handles.
   `wp_`, `__` and `_` are reserved.
7. **Enqueue assets**, never print `<script>` or `<link>` tags. Pass a version and set the footer or
   loading strategy explicitly: `wp_enqueue_script( $handle, $src, $deps, $ver, array( 'in_footer' => true ) )`.
   Load them only on the screens that need them.
8. **Ship assets locally.** No CDN or remote scripts, styles, fonts or images (Google Fonts included).
   Calls to an external service are allowed only when the readme documents the service.
9. **i18n**: text domain is a string literal equal to the plugin slug, never a variable or constant.
   Add a `/* translators: ... */` comment above any string with placeholders, and use numbered
   placeholders (`%1$s`) when there is more than one.
10. **Use the WordPress way** where one exists: `wp_remote_get` not cURL, `wp_json_encode`,
    `wp_safe_redirect` followed by `exit`, `wp_rand`, `gmdate` / `wp_date` not `date`, `WP_Filesystem`
    not `fopen` / `fwrite`, `wp_parse_url`, `wp_strip_all_tags`.
11. **Never write into the plugin folder.** Runtime files go to `wp_upload_dir()`, data goes to the
    database.
12. **Forbidden outright**: `eval`, `create_function`, backticks, `passthru`, `proc_open`, `goto`,
    heredoc / nowdoc, short tags (`<?`, `<?=` is flagged too), `move_uploaded_file` (use
    `wp_handle_upload`), obfuscated code, a custom updater or `Update URI` header pointing off
    WordPress.org, `ALLOW_UNFILTERED_UPLOADS`, `str_rot13`.
13. **No leftovers**: `error_log`, `var_dump`, `print_r`, `localhost` / `127.0.0.1` URLs, `ini_set`,
    `set_time_limit`, `error_reporting`.
14. **`register_setting()` always gets a `sanitize_callback`.**

## Audit workflow

### 1. Get findings from the real tool when possible

The real tool is always better than a simulation, so look for it first:

```bash
wp plugin check <slug-or-path> --format=json --fields=file,line,column,type,severity,code,message
```

`scripts/run-plugin-check.sh <plugin-dir>` wraps this: it finds WP-CLI, checks that the `plugin-check`
plugin is active, and falls back to `npx @wp-now/wp-now` / `wp-env` hints when no site is available.
Useful flags (full list in `references/cli.md`): `--checks=`, `--exclude-checks=`, `--categories=`,
`--ignore-codes=`, `--mode=update` for a plugin already in the directory, and
`--require=./wp-content/plugins/plugin-check/cli.php` to include runtime checks.

Check slugs (for `--checks`) and result codes (for `--ignore-codes`) are different things. One check
emits several codes.

### 2. No WordPress available: static prescan

When there is no site to run against (CI sandbox, bare repo), run:

```bash
python3 scripts/prescan.py <plugin-dir>            # human readable
python3 scripts/prescan.py <plugin-dir> --json     # machine readable
```

It is a heuristic approximation of the most common PCP findings (ABSPATH guards, forbidden functions,
unescaped output, raw superglobals, unprepared SQL, remote assets, header and readme mismatches,
files that must not ship). It has no tokenizer, so expect some false positives and some misses. Treat
its output as a list of places to read, then confirm each one by looking at the code. Say clearly in
the report that the result came from the prescan and not from PCP itself.

### 3. Review what tools cannot see

Read `references/checks.md` for the full catalog (every check slug, what triggers it, the fix) and
`references/readme-and-headers.md` for the metadata rules. Points that need a human style read:

- Capability checks next to every nonce check (PCP sees the nonce, not the missing `current_user_can`).
- Whether escaping matches the context (an `esc_html` inside an `href` passes the sniff and is wrong).
- External services: is each one disclosed in the readme with links to its terms and privacy policy?
- Bundled libraries: unmodified, GPL compatible, and not one WordPress already ships (jQuery, etc.).
- Trademarks in the slug or name (`woocommerce`, `paypal`, `wordpress` at the start of a slug...).
- `uninstall.php` cleans up options and tables, and is guarded by `WP_UNINSTALL_PLUGIN`.

### 4. Fix in this order

1. `ERROR` results, highest severity first. Security group first: `late_escaping`, `direct_db`,
   nonce and sanitization, `direct_file_access`, `safe_redirect`.
2. Things that block submission regardless of code quality: header fields, readme, licence,
   `file_type` (hidden files, VCS dirs, archives), `plugin_updater`, `trademarks`.
3. `WARNING` results: fix when the fix is cheap or the warning is correct; otherwise leave it and
   explain why in the report.
4. Performance category last.

Fix one result code across the whole plugin at a time rather than one file at a time: the pattern
repeats, and the diff stays reviewable. After each batch, rerun the tool and confirm the count dropped.
Behaviour must not change: escaping the wrong way (double encoding HTML that was meant to render,
`esc_html` on a value that is intentionally markup) breaks the UI, so when a variable legitimately
holds HTML use `wp_kses_post` or `wp_kses` with an explicit allowlist.

Renaming prefixes, options or hooks is a breaking change for existing installs. Do not do it silently:
propose it, and when it is done keep a migration (read the old option, write the new one) or a
backward compatible alias.

### 5. Suppressions

Only for confirmed false positives, on the narrowest scope, with the exact sniff code and a reason:

```php
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, no core API; result cached below.
$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}myplugin_log WHERE id = %d", $id ) );
```

Never suppress `EscapeOutput`, `PreparedSQL` or `ValidatedSanitizedInput` to make a report green.
For files that should not be scanned locally (build output, tests), use `.pcpignore` with
`--use-pcpignore`. WordPress.org does not honour it, so it is a local and CI convenience only.

## Report format

Finish an audit with this structure so results are comparable between runs:

```markdown
# Plugin Check report: <plugin name> <version>
Source: <"wp plugin check" vX | static prescan (heuristic)>   Mode: <new|update>

## Summary
| Type | Before | After |
| ERROR | n | n |
| WARNING | n | n |

## Fixed
- <result code> (<count>): what was changed, in which files

## Remaining
- <result code> (<count>) <file:line>: why it is left, what it would take

## Needs a decision
- anything that changes behaviour, renames public names, or drops a feature

## Not verifiable here
- runtime checks, or anything the prescan cannot see
```

## Housekeeping note for this skill

PCP's `file_type` check flags AI tooling directories (`.claude`, `.cursor`, `.github`...) with the code
`ai_instruction_directory`, and unexpected markdown files in the plugin root. A skill living in
`.claude/` inside a plugin repository is fine for development but must be left out of the release
archive: list it in `.distignore` (used by `wp dist-archive`) and keep it out of the SVN `trunk`.

## Reference files

- `references/checks.md`: every PCP check slug by category, triggers, result codes, fix. Read during an audit.
- `references/php-patterns.md`: before/after code for escaping, sanitizing, nonces, SQL, enqueueing, i18n, files, HTTP. Read when writing or fixing PHP.
- `references/readme-and-headers.md`: plugin header and readme.txt rules, valid templates. Read when touching metadata or preparing a release.
- `references/cli.md`: WP-CLI commands, flags, CI usage, local environment setup.
