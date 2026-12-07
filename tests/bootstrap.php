<?php
/**
 * Minimal WordPress stand-in for the plugin tests.
 *
 * These tests run with plain PHP ("php tests/run.php"): no WordPress, no
 * database, no network. Only the handful of WordPress functions the tested
 * files call are replaced by simple versions below. They check the plugin
 * logic, they do not replace a manual test on a real site.
 */

error_reporting(E_ALL);

define('ABSPATH', '/wp/');
define('DAY_IN_SECONDS', 86400);
define('HOUR_IN_SECONDS', 3600);
define('ARRAY_A', 'ARRAY_A');
define('WUSPSC_VERSION', 'test');
define('WUSPSC_PLUGIN_DIR', '/wp/plugin/');
define('WPUSSC_ROOT', dirname(__DIR__));

// State the tests can read and change.
$GLOBALS['wpussc_test'] = array(
    'options'    => array(),
    'transients' => array(),
    'mails'      => array(),
    'posts'      => array(),
    'http_body'  => 'VERIFIED',
    'is_admin'   => false,
    'doing_ajax' => false,
    'doing_cron' => false,
    'failures'   => 0,
    'checks'     => 0,
);

/** Thrown instead of a redirect, so a test can read where the code wanted to go. */
class WPUSSC_Test_Redirect extends Exception
{
}

/** Records one check and prints its result. */
function check($condition, $label)
{
    $GLOBALS['wpussc_test']['checks']++;
    if (!$condition) {
        $GLOBALS['wpussc_test']['failures']++;
    }
    echo ($condition ? '  ok    ' : '  FAIL  ') . $label . "\n";
}

/** Loads one function out of a plugin file, without running the rest of the file. */
function load_function($file, $name)
{
    $source = file_get_contents(WPUSSC_ROOT . '/' . $file);
    if (!preg_match('/^function ' . preg_quote($name, '/') . '\(.*?^}\r?$/ms', $source, $match)) {
        throw new RuntimeException("Function $name not found in $file");
    }
    eval(str_replace('__FILE__', var_export(WPUSSC_ROOT . '/' . $file, true), $match[0]));
}

register_shutdown_function(function () {
    $t = $GLOBALS['wpussc_test'];
    if ($t['failures'] > 0 || $t['checks'] === 0) {
        exit(1);
    }
});

// Options and transients.
function add_option($k, $v = '')
{
    if (!isset($GLOBALS['wpussc_test']['options'][$k])) {
        $GLOBALS['wpussc_test']['options'][$k] = $v;
    }
}
function get_option($k, $d = false)
{
    return isset($GLOBALS['wpussc_test']['options'][$k]) ? $GLOBALS['wpussc_test']['options'][$k] : $d;
}
function update_option($k, $v, $autoload = null)
{
    $GLOBALS['wpussc_test']['options'][$k] = $v;
    return true;
}
function delete_option($k)
{
    unset($GLOBALS['wpussc_test']['options'][$k]);
}
function get_transient($k)
{
    return isset($GLOBALS['wpussc_test']['transients'][$k]) ? $GLOBALS['wpussc_test']['transients'][$k] : false;
}
function set_transient($k, $v, $e = 0)
{
    $GLOBALS['wpussc_test']['transients'][$k] = $v;
    return true;
}
function delete_transient($k)
{
    unset($GLOBALS['wpussc_test']['transients'][$k]);
}

// Hooks: nothing is fired, filters return the value untouched.
function add_action()
{
}
function add_filter()
{
}
function do_action()
{
}
function add_shortcode()
{
}
function apply_filters($hook, $value)
{
    return $value;
}

// Translation and escaping.
function __($s)
{
    return $s;
}
function esc_html__($s)
{
    return $s;
}
function esc_attr__($s)
{
    return $s;
}
function esc_html_e($s)
{
    echo htmlspecialchars($s);
}
function esc_attr_e($s)
{
    echo htmlspecialchars($s);
}
function esc_html($s)
{
    return htmlspecialchars((string) $s);
}
function esc_attr($s)
{
    return htmlspecialchars((string) $s);
}
function esc_textarea($s)
{
    return htmlspecialchars((string) $s);
}
function esc_url($s)
{
    return $s;
}
function esc_url_raw($s)
{
    return $s;
}

// Sanitizing.
function sanitize_text_field($s)
{
    return trim(preg_replace('/[\r\n\t ]+/', ' ', strip_tags((string) $s)));
}
function sanitize_textarea_field($s)
{
    return trim(strip_tags((string) $s));
}
function sanitize_key($s)
{
    return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $s));
}
function sanitize_email($s)
{
    return filter_var($s, FILTER_VALIDATE_EMAIL) ? $s : '';
}
function is_email($s)
{
    return (bool) filter_var($s, FILTER_VALIDATE_EMAIL);
}
function wp_unslash($v)
{
    return $v;
}
function wp_strip_all_tags($s)
{
    return strip_tags($s);
}
function wp_specialchars_decode($s)
{
    return $s;
}
function absint($v)
{
    return abs((int) $v);
}

// Request context.
function is_admin()
{
    return $GLOBALS['wpussc_test']['is_admin'];
}
function wp_doing_ajax()
{
    return $GLOBALS['wpussc_test']['doing_ajax'];
}
function wp_doing_cron()
{
    return $GLOBALS['wpussc_test']['doing_cron'];
}
function rest_get_url_prefix()
{
    return 'wp-json';
}
function current_user_can()
{
    return true;
}
function check_admin_referer()
{
    return true;
}
function get_current_user_id()
{
    return 1;
}

// HTTP, mail, URLs.
function is_wp_error($r)
{
    return false;
}
function wp_remote_post($url, $args)
{
    return array('body' => $GLOBALS['wpussc_test']['http_body']);
}
function wp_remote_retrieve_body($r)
{
    return $r['body'];
}
function wp_mail(...$args)
{
    $GLOBALS['wpussc_test']['mails'][] = $args;
    return true;
}
function wp_safe_redirect($url)
{
    throw new WPUSSC_Test_Redirect($url);
}
function admin_url($path = '')
{
    return 'https://shop.test/wp-admin/' . $path;
}
function home_url($path = '')
{
    return 'https://shop.test' . $path;
}
function add_query_arg($args, $url)
{
    return $url . ($args ? '&' . http_build_query($args) : '');
}
function get_permalink($id)
{
    return 'https://shop.test/?p=' . $id;
}
function get_bloginfo()
{
    return 'Shop';
}
function plugin_basename($f)
{
    return 'plugin/wpussc-option.php';
}
function plugin_dir_path($f)
{
    return dirname($f) . '/';
}

// Posts.
function get_posts($args)
{
    return array();
}
function get_post($id)
{
    return null;
}
function wp_insert_post($post, $wp_error = false)
{
    $GLOBALS['wpussc_test']['posts'][] = $post;
    return count($GLOBALS['wpussc_test']['posts']) + 10;
}

// Small helpers.
function wp_json_encode($v)
{
    return json_encode($v);
}
function wp_generate_password($length, $special = true)
{
    return substr(bin2hex(random_bytes(20)), 0, $length);
}
function wp_date($format, $timestamp)
{
    return date('Y-m-d H:i', $timestamp);
}
function mysql2date($format, $date)
{
    return $date;
}
function number_format_i18n($n, $decimals = 0)
{
    return number_format($n, $decimals);
}
function wp_list_pluck($list, $key)
{
    return array_column($list, $key);
}
function shortcode_atts($defaults, $atts)
{
    return $atts + $defaults;
}
function checked($checked, $current = true, $display = true)
{
    $html = (string) $checked === (string) $current ? ' checked="checked"' : '';
    if ($display) {
        echo $html;
    }
    return $html;
}
function selected($selected, $current = true, $display = true)
{
    $html = (string) $selected === (string) $current ? ' selected="selected"' : '';
    if ($display) {
        echo $html;
    }
    return $html;
}
function wp_nonce_field($action = -1, $name = '_wpnonce', $referer = true, $display = true)
{
    $html = '<input type="hidden" name="' . $name . '" value="nonce">';
    if ($display) {
        echo $html;
    }
    return $html;
}

/** Stand-in for $wpdb: one contacts table with the rows a test gives it. */
class WPUSSC_Test_DB
{
    public $prefix = 'wp_';
    public $rows   = array();

    public function esc_like($s)
    {
        return $s;
    }
    public function prepare($query, ...$args)
    {
        return $query;
    }
    public function get_var($query)
    {
        return strpos($query, 'SHOW TABLES') === 0 ? 'wp_wpussc_form_submited' : count($this->rows);
    }
    public function get_results($query, $output = null)
    {
        return $this->rows;
    }
}

/** Stand-in for the WordPress filesystem object (read only). */
class WPUSSC_Test_Filesystem
{
    public $method = 'direct';

    public function exists($file)
    {
        return file_exists($file);
    }
    public function get_contents($file)
    {
        return file_get_contents($file);
    }
}
function WP_Filesystem()
{
    $GLOBALS['wp_filesystem'] = new WPUSSC_Test_Filesystem();
    return true;
}
