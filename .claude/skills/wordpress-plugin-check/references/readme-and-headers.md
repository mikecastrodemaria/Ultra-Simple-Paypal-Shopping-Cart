# Plugin header and readme.txt rules

Covers the `plugin_header_fields`, `plugin_readme` and `trademarks` checks. These block a submission
regardless of code quality, and they are the cheapest findings to fix.

## Main file header

```php
<?php
/**
 * Plugin Name:       My Plugin
 * Plugin URI:        https://example.com/my-plugin
 * Description:       One sentence saying what the plugin does.
 * Version:           1.4.2
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Jane Doe
 * Author URI:        https://example.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       my-plugin
 * Domain Path:       /languages
 * Requires Plugins:  woocommerce
 */
```

| Result code | Rule |
| --- | --- |
| `plugin_header_invalid_plugin_name`, `plugin_header_unsupported_plugin_name` | Name present, not the default "Plugin Name", contains real letters. |
| `plugin_header_missing_plugin_description`, `plugin_header_invalid_plugin_description` | Description present and not placeholder text. |
| `plugin_header_missing_plugin_version`, `plugin_header_invalid_plugin_version` | Version present, digits and dots only (`1.4.2`). |
| `plugin_header_invalid_plugin_uri`, `..._plugin_uri_domain` | Valid URL, not a placeholder or discouraged domain (`example.com`, wordpress.org itself). Must differ from Author URI. |
| `plugin_header_invalid_author_uri`, `..._author_uri_domain` | Same for Author URI. |
| `plugin_header_no_license`, `plugin_header_invalid_license` | GPLv2 or later compatible licence, ideally an SPDX identifier. |
| `license_mismatch` | Header licence equals readme licence. |
| `plugin_header_invalid_requires_wp`, `plugin_header_nonexistent_requires_wp` | `Requires at least` is a real WordPress version in `x.y` form. |
| `plugin_header_invalid_requires_php` | `x.y` or `x.y.z`. |
| `plugin_header_invalid_requires_plugins`, `plugin_header_requires_plugins_not_in_directory` | Comma separated WordPress.org slugs that exist. |
| `plugin_header_invalid_domain_path`, `plugin_header_nonexistent_domain_path` | Starts with `/`, folder exists. |
| `textdomain_mismatch`, `textdomain_invalid_format` | Text Domain equals the plugin slug; lowercase, digits, hyphens. |
| `plugin_header_invalid_network` | `Network: true` only. |
| `plugin_header_restricted_fields` | No `Update URI` and other fields not allowed in the directory. |
| `plugin_header_tested_up_to_not_allowed` | `Tested up to` belongs in readme.txt, not in the plugin header. |

The slug is the folder name on WordPress.org. Main file name, text domain and slug should match.

## readme.txt

```
=== My Plugin ===
Contributors: janedoe
Donate link: https://example.com/donate
Tags: cart, ecommerce, payments
Requires at least: 6.2
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.4.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Short description, 150 characters at most, no markup.

== Description ==

== Installation ==

== Frequently Asked Questions ==

== Screenshots ==

== Changelog ==

= 1.4.2 =
* Fix: ...

== Upgrade Notice ==

= 1.4.2 =
Security hardening. Update recommended.
```

| Result code | Rule |
| --- | --- |
| `no_plugin_readme` | A `readme.txt` (or `readme.md`) exists at the plugin root. `readme.txt` is the one WordPress.org parses. |
| `empty_plugin_name`, `invalid_plugin_name`, `mismatched_plugin_name` | `=== Name ===` present, not the template default, equal to the header `Plugin Name`. |
| `no_stable_tag`, `trunk_stable_tag`, `stable_tag_mismatch` | `Stable tag` present, never `trunk`, equal to the header `Version`. |
| `no_license`, `invalid_license`, `license_mismatch` | GPL compatible, same as the header. |
| `outdated_tested_upto_header`, `nonexistent_tested_upto_header`, `invalid_tested_upto_minor` | `Tested up to` is the current major WordPress release in `x.y` form. No patch number (`6.8`, not `6.8.1`), not a version that does not exist yet (one minor ahead is tolerated during beta). |
| `readme_invalid_contributors`, `readme_reserved_contributors`, `readme_restricted_contributors` | WordPress.org usernames, comma separated, lowercase; not reserved names. |
| `readme_invalid_donate_link`, `readme_invalid_donate_link_domain` | Valid URL, not a placeholder domain. |
| `too_many_tags`, `ignored_tags` | At most 5 tags; no banned generic tags (`plugin`, `wordpress`). |
| `trimmed_short_description`, `no_short_description_present` | Present, 150 characters at most. |
| `upgrade_notice_limit` | Each upgrade notice 300 characters at most. |
| `default_readme_text` | No leftover text from the readme template. |
| `readme_description_non_official_language`, `readme_short_description_non_official_language` | The readme is written in English. Translations go through translate.wordpress.org. |
| `requires_header_ignored`, `tested_header_ignored` (and the Requires PHP equivalent) | Malformed version values are ignored by the parser: fix the format. |

Reviewer expectations PCP cannot verify:

- **External services section.** If the plugin talks to any third party (payment gateway, API, CDN,
  analytics), the readme has a section naming the service, what data is sent and when, with links to
  its terms of service and privacy policy.
- **Source code.** If minified or compiled assets ship, the readme links to the source repository or
  the sources are in the plugin.
- **No tracking without opt in**, no powered-by links without opt in, no upsell nags hijacking the
  admin.
- Changelog has an entry for the stable tag.
- Validate with https://wordpress.org/plugins/developers/readme-validator/ before submitting.

## Version bump checklist

The same number in four places, or `stable_tag_mismatch` appears:

1. Header `Version:`
2. The plugin's version constant, if any
3. readme.txt `Stable tag:`
4. A new `== Changelog ==` entry

Plus `Tested up to:` raised to the current WordPress major.

## Trademarks

The slug and display name must not begin with, or misuse, a protected term. `wp` is fine,
`wordpress` is not. Brand names are accepted in a descriptive "for X" position:
`simple-cart-for-paypal` passes where `paypal-simple-cart` does not. A plugin already hosted under an
older slug keeps it (use `--mode=update`), but the display name can still be asked to change.
