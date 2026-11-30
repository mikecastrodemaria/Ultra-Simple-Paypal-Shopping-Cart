# PHP patterns that pass Plugin Check

Before/after pairs for the findings that make up most reports. `myplugin` stands for the real prefix
and text domain.

## Contents

- [File guard](#file-guard)
- [Escaping output](#escaping-output)
- [Reading input](#reading-input)
- [Nonces and capabilities](#nonces-and-capabilities)
- [Database](#database)
- [Assets](#assets)
- [i18n](#i18n)
- [Files, HTTP, dates, misc](#files-http-dates-misc)
- [Settings](#settings)
- [Legacy plugin traps](#legacy-plugin-traps)

## File guard

```php
<?php
/**
 * File description.
 *
 * @package MyPlugin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
```

`uninstall.php` uses `WP_UNINSTALL_PLUGIN` instead of `ABSPATH`.

## Escaping output

Pick the function from where the value lands, not from what the value is.

| Context | Function |
| --- | --- |
| Text between tags | `esc_html()` |
| Attribute value | `esc_attr()` |
| `href`, `src`, `action` | `esc_url()` |
| Inside `<textarea>` | `esc_textarea()` |
| Inline JS string | `esc_js()`, or better `wp_json_encode()` + `wp_add_inline_script()` |
| Trusted markup with post level tags | `wp_kses_post()` |
| Markup with a custom allowlist (forms, inputs, svg) | `wp_kses( $html, $allowed )` |
| Integer | `absint()`, `(int)`, `intval()` are accepted by the sniff |
| Translated text | `esc_html__()`, `esc_html_e()`, `esc_attr__()`, `esc_attr_e()`, `esc_html_x()` |

```php
// Before
echo '<a href="' . $url . '" class="' . $class . '">' . $label . '</a>';
_e( 'Add to cart', 'myplugin' );
echo $html_block;
printf( __( 'Total: %s', 'myplugin' ), $total );

// After
echo '<a href="' . esc_url( $url ) . '" class="' . esc_attr( $class ) . '">' . esc_html( $label ) . '</a>';
esc_html_e( 'Add to cart', 'myplugin' );
echo wp_kses_post( $html_block );
/* translators: %s: formatted order total. */
printf( esc_html__( 'Total: %s', 'myplugin' ), esc_html( $total ) );
```

Functions that build a large HTML string and return it (typical shortcode callbacks) are fine: a
`return` is not output. The finding appears where the string is finally echoed. Two clean options:

```php
// 1. Escape each dynamic piece while building, then allow the known structure at the echo.
echo wp_kses( myplugin_render_cart(), myplugin_allowed_html() );

// 2. For shortcodes, return the string: WordPress echoes it, the plugin does not.
add_shortcode( 'myplugin_cart', 'myplugin_render_cart' );
```

An allowlist for form markup, since `wp_kses_post` strips `<form>`, `<input>`, `<select>`:

```php
function myplugin_allowed_html() {
	$allowed = wp_kses_allowed_html( 'post' );
	$allowed['form']   = array( 'action' => true, 'method' => true, 'class' => true, 'id' => true, 'target' => true );
	$allowed['input']  = array( 'type' => true, 'name' => true, 'value' => true, 'class' => true, 'id' => true, 'checked' => true, 'size' => true, 'alt' => true, 'src' => true );
	$allowed['select'] = array( 'name' => true, 'class' => true, 'id' => true );
	$allowed['option'] = array( 'value' => true, 'selected' => true );
	return $allowed;
}
```

Widgets:

```php
echo wp_kses_post( $args['before_widget'] );
echo wp_kses_post( $args['before_title'] ) . esc_html( $title ) . wp_kses_post( $args['after_title'] );
echo wp_kses_post( $args['after_widget'] );
```

Exceptions and `wp_die`: `wp_die( esc_html__( 'Not allowed.', 'myplugin' ) );`,
`throw new Exception( esc_html( $message ) );`.

## Reading input

Order matters: exists, unslash, sanitize.

```php
// Before
$name = $_POST['name'];
$qty  = $_POST['qty'];
$ids  = $_POST['ids'];
$page = $_GET['page'];
$host = $_SERVER['HTTP_HOST'];

// After
$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
$qty  = isset( $_POST['qty'] ) ? absint( $_POST['qty'] ) : 0;
$ids  = isset( $_POST['ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) : array();
$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
```

Sanitizers by type: `sanitize_text_field`, `sanitize_textarea_field`, `sanitize_email`, `sanitize_key`,
`sanitize_title`, `sanitize_file_name`, `sanitize_hex_color`, `esc_url_raw` (URLs for storage),
`absint` / `intval` / `floatval`, `wp_kses_post` (rich text), `rest_sanitize_boolean`. Casting to int
or float removes the need for `wp_unslash`.

Prices and amounts: `floatval( wp_unslash( ... ) )` then `number_format` with explicit separators;
never trust a price coming from the browser for a real charge.

`$_SESSION` and `$_COOKIE` values are input too: sanitize on read, escape on output.

## Nonces and capabilities

Form:

```php
<form method="post">
	<?php wp_nonce_field( 'myplugin_save_settings', 'myplugin_nonce' ); ?>
```

Handler:

```php
if ( ! isset( $_POST['myplugin_nonce'] )
	|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['myplugin_nonce'] ) ), 'myplugin_save_settings' ) ) {
	wp_die( esc_html__( 'Security check failed.', 'myplugin' ) );
}
if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'You are not allowed to do this.', 'myplugin' ) );
}
```

Admin shortcut: `check_admin_referer( 'myplugin_save_settings', 'myplugin_nonce' );`
AJAX: `check_ajax_referer( 'myplugin_ajax', 'nonce' );` with the nonce passed by `wp_localize_script`
or `wp_add_inline_script`. REST: a `permission_callback` on every route (`__return_true` only for
truly public data).

Front end forms for logged out visitors (a cart, for example) still take a nonce: it protects against
cross site submissions even if it is not an authentication.

Read only `$_GET` used for display (tab, paging, sort) triggers `NonceVerification.Recommended`. When
no state changes, a narrow ignore with the reason is the accepted practice:

```php
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab selection, no state change.
$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
```

## Database

```php
// Before
$wpdb->get_results( "SELECT * FROM {$wpdb->prefix}myplugin_coupons WHERE code = '$code'" );
$wpdb->query( "DELETE FROM $table WHERE id = " . $id );
$wpdb->get_results( "SELECT * FROM $table WHERE name LIKE '%$term%'" );

// After
$wpdb->get_results(
	$wpdb->prepare( "SELECT * FROM {$wpdb->prefix}myplugin_coupons WHERE code = %s", $code )
);
$wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) );
$wpdb->get_results(
	$wpdb->prepare( 'SELECT * FROM %i WHERE name LIKE %s', $table, '%' . $wpdb->esc_like( $term ) . '%' )
);
```

- `%i` needs WordPress 6.2. If `Requires at least` is lower, interpolate only `$wpdb->prefix` based
  names and keep every value in a placeholder.
- `IN ()` lists: `implode( ',', array_fill( 0, count( $ids ), '%d' ) )` then spread `$ids` in `prepare`.
- `dbDelta()` for table creation, in the activation hook, with `$wpdb->get_charset_collate()`.
- Cache repeated reads: `wp_cache_get` / `wp_cache_set`, or transients.

## Assets

```php
// Before
echo '<script src="' . plugins_url( 'js/cart.js', __FILE__ ) . '"></script>';
echo '<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Roboto">';
wp_enqueue_script( 'cart', plugins_url( 'js/cart.js', __FILE__ ) );

// After
add_action( 'wp_enqueue_scripts', 'myplugin_enqueue_assets' );
function myplugin_enqueue_assets() {
	wp_enqueue_style( 'myplugin-cart', plugins_url( 'css/cart.css', __FILE__ ), array(), MYPLUGIN_VERSION );
	wp_enqueue_script(
		'myplugin-cart',
		plugins_url( 'js/cart.js', __FILE__ ),
		array( 'jquery' ),
		MYPLUGIN_VERSION,
		array( 'in_footer' => true )
	);
	wp_add_inline_script(
		'myplugin-cart',
		'window.mypluginCart = ' . wp_json_encode( array( 'ajaxUrl' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'myplugin_ajax' ) ) ) . ';',
		'before'
	);
}
```

- The array form of the 5th argument needs WordPress 6.3; use `true` for older minimums.
- Admin: hook `admin_enqueue_scripts` and return early unless `$hook_suffix` is the plugin's screen.
- Inline CSS: `wp_add_inline_style( 'myplugin-cart', $css )`.
- Remote fonts, icon sets and JS libraries are downloaded into the plugin and enqueued locally.
- Use core handles (`jquery`, `jquery-ui-*`, `wp-color-picker`, `thickbox`) rather than bundling copies.

## i18n

```php
// Before
__( 'Cart', $domain );
__( 'Cart', MYPLUGIN_DOMAIN );
sprintf( __( '%s items for %s', 'myplugin' ), $n, $total );
__( $label, 'myplugin' );

// After
__( 'Cart', 'myplugin' );
/* translators: 1: number of items, 2: formatted total. */
sprintf( __( '%1$s items for %2$s', 'myplugin' ), $n, $total );
// Dynamic strings cannot be extracted: translate each known literal instead.
```

- Text domain equals the plugin slug: lowercase letters, digits and hyphens only.
- Plurals: `_n( '%d item', '%d items', $n, 'myplugin' )`.
- For plugins hosted on WordPress.org with `Requires at least` 4.6 or more, `load_plugin_textdomain()`
  is unnecessary and reported as discouraged. Remove it unless translations ship inside the plugin for
  a reason.

## Files, HTTP, dates, misc

| Instead of | Use |
| --- | --- |
| `curl_*`, `file_get_contents( $url )` | `wp_remote_get()` / `wp_remote_post()`, check `is_wp_error()`, `wp_remote_retrieve_body()` |
| `json_encode()` | `wp_json_encode()` |
| `wp_redirect()` | `wp_safe_redirect()` + `exit;` |
| `rand()`, `mt_rand()` | `wp_rand()` |
| `date()` | `gmdate()` (UTC) or `wp_date()` (site timezone) |
| `parse_url()` | `wp_parse_url()` |
| `strip_tags()` | `wp_strip_all_tags()` |
| `unlink()` | `wp_delete_file()` |
| `mkdir()` | `wp_mkdir_p()` |
| `fopen/fwrite/fclose`, `chmod`, `rename` | `WP_Filesystem()` then `$wp_filesystem->put_contents()` etc. |
| `move_uploaded_file()` | `wp_handle_upload()` / `media_handle_upload()` |
| `error_log()`, `var_dump()`, `print_r()` | remove, or gate behind `WP_DEBUG` with a justified ignore |
| `serialize()` / `unserialize()` | `maybe_serialize()` or JSON; never unserialize user input |
| `session_start()` | not a PCP error, but breaks page caching and is questioned in review: prefer a cookie plus transient or user meta, or start the session only when the cart is actually used |
| `<<<EOT` heredoc | string concatenation or a template file with `?> ... <?php` |
| `` `cmd` ``, `exec`, `system`, `shell_exec` | remove |

Writing files:

```php
$upload = wp_upload_dir();
$dir    = trailingslashit( $upload['basedir'] ) . 'myplugin';
wp_mkdir_p( $dir );
```

## Settings

```php
register_setting(
	'myplugin_options',
	'myplugin_currency',
	array(
		'type'              => 'string',
		'sanitize_callback' => 'sanitize_text_field',
		'default'           => 'USD',
	)
);
```

Options saved by hand (`update_option` in a custom handler) follow the input rules above: nonce,
capability, unslash, sanitize.

Menu pages take a string slug, not `__FILE__`:
`add_options_page( $title, $menu, 'manage_options', 'myplugin-settings', 'myplugin_render_settings' );`

## Legacy plugin traps

Seen again and again in plugins written before 2015:

- A hidden form field carries the price, and the handler trusts it. Sanitizing is not enough: sign the
  value (`wp_hash( $name . '|' . $price )`) or look the price up server side.
- `extract( shortcode_atts( ... ) )`: replace with explicit array access.
- `$_SERVER['PHP_SELF']` / `REQUEST_URI` echoed into a form action: classic XSS. Use
  `esc_url( admin_url( 'options-general.php?page=myplugin-settings' ) )` or an empty action.
- `stripslashes( $_POST[...] )`: becomes `wp_unslash()` plus a sanitizer.
- `get_option()` output echoed raw into inputs: `esc_attr()`; into textareas: `esc_textarea()`.
- `create_function` widget registration: named function or closure.
- `mysql_real_escape_string`, `$wpdb->escape()`: `$wpdb->prepare()`.
- Unprefixed helper names (`get_cart()`, `reset_cart()`, `Cart` class): collide with other plugins and
  fail `prefixing`.
- Bundled third party classes without guard or licence (a markdown parser, an old PHPMailer): add the
  licence, keep it unmodified, wrap in `class_exists`, or drop it.
- `if ( ! session_id() ) session_start();` at file load: move it to a hook and only when needed.
