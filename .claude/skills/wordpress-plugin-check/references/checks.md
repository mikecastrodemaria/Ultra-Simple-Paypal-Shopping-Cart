# Plugin Check catalog

Source: https://github.com/WordPress/plugin-check (`docs/checks.md`, `phpcs-rulesets/`, `includes/Checker/Checks/`).
The list of checks grows with each release. When a site is available, `wp plugin list-checks` is the
authority; this file explains what each check means and how to fix it.

Each result has a type (`ERROR` or `WARNING`) and a severity from 1 to 10 (default 5). The check slug
is used with `--checks` / `--exclude-checks`; the result code is used with `--ignore-codes`.

## Contents

- [Security](#security)
- [Plugin repo: code](#plugin-repo-code)
- [Plugin repo: files and packaging](#plugin-repo-files-and-packaging)
- [Plugin repo: metadata](#plugin-repo-metadata)
- [General](#general)
- [Performance](#performance)
- [The plugin_review_phpcs ruleset in detail](#the-plugin_review_phpcs-ruleset-in-detail)

## Security

| Check | Triggers | Fix |
| --- | --- | --- |
| `late_escaping` | Output not escaped at the echo. Sniffs: `WordPress.Security.EscapeOutput.OutputNotEscaped`, `.UnsafePrintingFunction` (`_e`, `_ex`), `.ExceptionNotEscaped`. | Wrap in the right `esc_*` / `wp_kses*` at the output call. `esc_html_e()` instead of `_e()`. Widget wrappers (`before_widget`, `before_title`...) go through `wp_kses_post()`. |
| `direct_db` | Escaping in direct queries. `WordPress.DB.PreparedSQL.NotPrepared` (error), `.InterpolatedNotPrepared` (warning), `WordPress.DB.PreparedSQLPlaceholders.*`. | `$wpdb->prepare()` with placeholders; `%i` for table and column names; `$wpdb->esc_like()` for LIKE. Never quote `%s` yourself. |
| `direct_db_queries` | Any `$wpdb->query/get_*` call. `WordPress.DB.DirectDatabaseQuery.DirectQuery`, `.NoCaching`, `.SchemaChange`. Warnings. | Use a core API when one exists. For custom tables, keep the query, add `wp_cache_get/set` around reads, and a justified `phpcs:ignore`. |
| `direct_file_access` | PHP file with executable code and no `ABSPATH` guard. | `if ( ! defined( 'ABSPATH' ) ) { exit; }` at the top. |
| `safe_redirect` | `wp_redirect()` used. | `wp_safe_redirect()` then `exit;`. For a legitimate external host, allow it with the `allowed_redirect_hosts` filter. |

Also security relevant but reported by `plugin_review_phpcs`: `WordPress.Security.NonceVerification.Missing`
/ `.Recommended`, `WordPress.Security.ValidatedSanitizedInput.InputNotSanitized` / `.MissingUnslash` /
`.InputNotValidated`. They are warnings because the sniff fires on every superglobal access, but a
reviewer treats a real missing nonce or missing sanitization as blocking.

## Plugin repo: code

| Check | Triggers | Fix |
| --- | --- | --- |
| `plugin_review_phpcs` | The WordPress.org review ruleset. See the last section. | Per sniff. |
| `prefixing` | Functions, classes, constants, globals, hook names defined without a unique prefix, or prefix shorter than 4 characters, or reserved (`wp`, `_`, `__`). | Prefix or namespace everything. Breaking for existing installs when it concerns options or hooks: migrate. |
| `setting_sanitization` | `register_setting()` without a sanitize callback, or with a dynamic argument the check cannot read. | `register_setting( 'group', 'myplugin_opt', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ) );` |
| `enqueued_resources` | `<script>` / `<link rel="stylesheet">` / `<style>` printed in PHP (`WordPress.WP.EnqueuedResources.NonEnqueuedScript` / `NonEnqueuedStylesheet`), enqueue without version (`WordPress.WP.EnqueuedResourceParameters.MissingVersion`, `.NoExplicitVersion`, `.NotInFooter`). | `wp_enqueue_script/style` on `wp_enqueue_scripts` or `admin_enqueue_scripts`; inline code via `wp_add_inline_script/style`. |
| `offloading_files` | Assets loaded from remote hosts or CDNs (googleapis, cdnjs, jsdelivr, unpkg, bootstrapcdn, gravatar-like image hosts, etc.). | Bundle the file in the plugin. Fonts included. |
| `write_file` | `fopen/fwrite/file_put_contents/mkdir` etc. targeting the plugin directory (`plugin_dir_path`, `__DIR__`, `WP_PLUGIN_DIR`). | Write under `wp_upload_dir()['basedir'] . '/myplugin/'` or store in the database. |
| `localhost` | `localhost` or `127.0.0.1` in PHP. | Remove; make the URL configurable. |
| `plugin_updater` | `Update URI` header, custom updater classes or libraries (`plugin-update-checker`...), hooks into `pre_set_site_transient_update_plugins`, `auto_update_plugin`. Codes `plugin_updater_detected`, `update_modification_detected`. | Remove. Updates on WordPress.org come only from WordPress.org. |
| `code_obfuscation` | Zend Guard, SourceGuardian, ionCube. Code `obfuscated_code_detected`, ERROR severity 7. | Ship readable source. |
| `minified_files` | Minified PHP, or files that fail to tokenize. | Ship readable PHP. Minified JS/CSS is fine if the source is in the plugin or linked in the readme. |
| `no_unfiltered_uploads` | `ALLOW_UNFILTERED_UPLOADS`. | Remove; use the `upload_mimes` filter for specific types. |
| `plugin_content` | Guideline violations in content, for example links asking for 5 star reviews (`reviews/?filter=5`). | Link to the plain reviews page. |
| `external_admin_menu_links` | A top level `add_menu_page` pointing to an external URL. | Link from inside the plugin's own screen. |
| `menu_image_icon` | PNG/JPG/GIF as admin menu icon. | `dashicons-*` or a base64 `data:image/svg+xml` URI. |
| `wp_functions_compatibility` | A WordPress function newer than `Requires at least`. | Raise `Requires at least` or guard with `function_exists`. |
| `plugin_uninstall` | `uninstall.php` without the `WP_UNINSTALL_PLUGIN` guard, or problems in uninstall logic. | `if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) { exit; }` first. |
| `react_usage` | React patterns removed in React 19 (`ReactDOM.render`, `findDOMNode`, string refs, legacy context, `defaultProps` on function components). | `createRoot` from `@wordpress/element`; modern patterns. |

## Plugin repo: files and packaging

`file_type` result codes and what they mean:

| Code | Meaning | Fix |
| --- | --- | --- |
| `hidden_files` | Dotfiles: `.DS_Store`, `.gitignore`, `.editorconfig`... | Exclude from the release. |
| `vcs_present` | `.git`, `.svn`, `.hg`, `.bzr`. | Exclude. |
| `compressed_files` | `.zip`, `.gz`, `.tgz`, `.rar`, `.tar`, `.7z`... | Exclude. |
| `phar_files` | `.phar`. | Exclude. |
| `application_detected` | `.exe`, `.sh`, `.bin`, `.dmg`, `.pkg`, `.iso`, `.o`, `.obj`... | Exclude. |
| `badly_named_files` | Names with spaces or special characters. | Rename. |
| `case_sensitive_files` / `case_sensitive_folders` | Two paths differing only by case. | Rename one. |
| `library_core_files` | A library WordPress already bundles (jQuery, jQuery UI, PHPMailer...). | Use the core handle. |
| `ai_instruction_directory` | `.cursor`, `.claude`, `.aider`, `.continue`, `.windsurf`, `.ai`. | Exclude from the release. |
| `github_directory` | `.github`. | Exclude. |
| `unexpected_markdown_file` | Markdown in the plugin root other than the expected ones (README, CHANGELOG, LICENSE style). | Move to `docs/` or exclude. |
| `missing_composer_json_file` | `vendor/` present without `composer.json`. | Ship `composer.json`. |

Not flagged by a dedicated code but rejected by reviewers: `debug.log`, `node_modules`, tests, build
tooling, `.map` files without sources.

A `.distignore` at the plugin root keeps all of this out of `wp dist-archive` builds:

```
.git
.svn
.github
.claude
.DS_Store
.distignore
.gitignore
.editorconfig
phpcs.xml
node_modules
tests
*.log
*.zip
*.map
```

## Plugin repo: metadata

| Check | Covers |
| --- | --- |
| `plugin_header_fields` | Main file header. Details in `readme-and-headers.md`. |
| `plugin_readme` | `readme.txt`. Details in `readme-and-headers.md`. |
| `trademarks` | Slug or name starting with or containing a protected term (`wordpress`, `woocommerce`, `google`, `facebook`, `paypal` and many others; `wp` is fine). "for X" style names are accepted for many marks: "Simple Cart for PayPal", not "PayPal Simple Cart". |

## General

| Check | Triggers | Fix |
| --- | --- | --- |
| `i18n_usage` | `WordPress.WP.I18n.*`: non literal text domain or string, missing or mismatched text domain (`textdomain_mismatch`, `textdomain_invalid_format`), `MissingTranslatorsComment`, `UnorderedPlaceholdersText`, `MissingSingularPlaceholder`, `NoEmptyStrings`, `NoHtmlWrappedStrings`. Also `load_plugin_textdomain()` now discouraged for directory plugins (WP 4.6+ loads translations automatically). | Literal strings, literal domain equal to the slug, translators comments, numbered placeholders. |
| `ai_provider` | Direct integration with a third party AI provider. | Recommendation only: consider the WordPress AI Client. |

## Performance

| Check | Triggers | Fix |
| --- | --- | --- |
| `performant_wp_query_params` | `posts_per_page => -1` or over 100, `nopaging`, `post__not_in`, `meta_query` / `tax_query` on unindexed values, `suppress_filters`. `WordPress.DB.SlowDBQuery.*`, `WordPressVIPMinimum.Performance.*`. | Paginate, filter in PHP, cache. |
| `enqueued_scripts_in_footer` | `wp_enqueue_script` / `wp_register_script` without the 5th argument. | `array( 'in_footer' => true )` or `'strategy' => 'defer'`. |
| `non_blocking_scripts` | Runtime: blocking scripts in the head. | `defer` / `async` strategy, or footer. |
| `enqueued_scripts_size` / `enqueued_styles_size` | Runtime: more than 293 KB of scripts or styles on a page. | Split, load conditionally. |
| `enqueued_scripts_scope` / `enqueued_styles_scope` | Runtime: an asset loaded on every page. | Enqueue only where the shortcode, block or screen is present (`has_shortcode`, `has_block`, `$hook_suffix`). |

Runtime checks only run from WP Admin, or from WP-CLI with `--require=.../plugin-check/cli.php`.

## The plugin_review_phpcs ruleset in detail

From `phpcs-rulesets/plugin-check.ruleset.xml`. Severity 7 entries are the ones reviewers never let pass.

**Errors**

- `Generic.PHP.ForbiddenFunctions`: `eval`, `create_function`, `passthru`, `proc_open`,
  `move_uploaded_file`, `str_rot13`, and WordPress private functions (`_cleanup_header_comment`,
  `_get_plugin_data_markup_translate`, `_transition_post_status`, `_wp_post_revision_fields`,
  `do_shortcode_tag`, `get_post_type_labels`, `wp_get_sidebars_widgets`, `wp_get_widget_defaults`).
- `Generic.PHP.BacktickOperator`, `Generic.PHP.DiscourageGoto.Found`.
- `PluginCheck.CodeAnalysis.Heredoc`: heredoc and nowdoc (they hide unescaped output).
- `Generic.PHP.DisallowShortOpenTag.Found` / `.EchoFound`, `Generic.PHP.DisallowAlternativePHPTags`.
- `WordPress.DB.RestrictedClasses` / `RestrictedFunctions`: `mysqli`, `PDO`, `mysql_*`, `mysqli_*`. Use `$wpdb`.
- `WordPress.WP.AlternativeFunctions`: `curl_*` (use `wp_remote_*`), `parse_url` (`wp_parse_url`),
  `strip_tags` (`wp_strip_all_tags`), `rand` / `mt_rand` (`wp_rand`), `unlink` (`wp_delete_file`),
  `rename`, `fopen`, `fwrite`, `fclose`, `fread`, `is_writable`, `mkdir`, `rmdir`, `chmod`, `touch`...
  (`WP_Filesystem`). `json_encode`, `file_get_contents` and `file_put_contents` are excluded from this
  rule here, but `wp_json_encode` remains the right call.
- `WordPress.WP.DiscouragedConstants`: `STYLESHEETPATH`, `TEMPLATEPATH`, `PLUGINDIR`, `MUPLUGINDIR`,
  `HEADER_IMAGE`...
- `WordPress.WP.DeprecatedFunctions` / `DeprecatedClasses` / `DeprecatedParameters` /
  `DeprecatedParameterValues`: relative to the minimum supported WordPress version.
- `WordPress.DateTime.RestrictedFunctions`: `date()` (use `gmdate()` or `wp_date()`),
  `date_default_timezone_set()`.
- `WordPress.DB.PreparedSQL.NotPrepared`, `WordPress.DB.PreparedSQLPlaceholders.*`.
- `WordPress.Security.PluginMenuSlug`: `__FILE__` as menu slug discloses the server path. Use a string.

**Warnings**

- `WordPress.Security.NonceVerification`, `WordPress.Security.ValidatedSanitizedInput`.
- `WordPress.DB.PreparedSQL.InterpolatedNotPrepared`.
- `WordPress.PHP.DevelopmentFunctions`: `error_log`, `var_dump`, `var_export`, `print_r`,
  `debug_backtrace`, `trigger_error`, `error_reporting`, `phpinfo`.
- `Squiz.PHP.DiscouragedFunctions`: `set_time_limit`, `ini_set`, `ini_alter`, `dl`.
- `WordPress.WP.DiscouragedFunctions`: `query_posts`, `wp_reset_query`.
- `PluginCheck.CodeAnalysis.ShortURL`: bit.ly style links.
- `WordPress.PHP.NoSilencedErrors`, `WordPress.PHP.DontExtract`, `WordPress.PHP.IniSet`,
  `WordPress.PHP.DiscouragedPHPFunctions` (`serialize`, `unserialize`, `base64_*`, `urlencode`,
  `system`, `exec`, `shell_exec`, `popen`).

The review ruleset also skips known third party folders: `vendor`, `vendors`, `node_modules`,
`freemius`, `cmb2`, `redux-framework`, `tgm-plugin-activation`, `dompdf`, `guzzlehttp`,
`plugin-update-checker` (the folder is skipped by PHPCS, the `plugin_updater` check still flags it).
