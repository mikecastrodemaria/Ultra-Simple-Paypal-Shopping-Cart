<?php
/**
 * Loading of the translations bundled with the plugin.
 */

require __DIR__ . '/bootstrap.php';

$lang_dir = sys_get_temp_dir() . '/wpussc-lang-' . getmypid();
mkdir($lang_dir . '/plugins', 0777, true);
define('WP_LANG_DIR', $lang_dir);

$GLOBALS['wpussc_loaded'] = array();
function determine_locale()
{
    return $GLOBALS['wpussc_locale'];
}
function load_textdomain($domain, $mofile, $locale = null)
{
    $GLOBALS['wpussc_loaded'][] = basename($mofile);
    return true;
}
load_function('wpussc-option.php', 'wpussc_load_bundled_translations');

$GLOBALS['wp_version']    = '6.7.2';
$GLOBALS['wpussc_locale'] = 'fr_FR';
check(wpussc_load_bundled_translations() === true && $GLOBALS['wpussc_loaded'] === array('wp-ultra-simple-paypal-shopping-cart-fr_FR.mo'), 'WordPress 6.7 without a language pack: the bundled French file is loaded');

$GLOBALS['wpussc_loaded'] = array();
$GLOBALS['wpussc_locale'] = 'it_IT';
check(wpussc_load_bundled_translations() === false && $GLOBALS['wpussc_loaded'] === array(), 'a language the plugin does not ship: nothing is loaded');

$GLOBALS['wpussc_locale'] = 'fr_FR';
$pack = $lang_dir . '/plugins/wp-ultra-simple-paypal-shopping-cart-fr_FR.mo';
touch($pack);
check(wpussc_load_bundled_translations() === false && $GLOBALS['wpussc_loaded'] === array(), 'a WordPress.org language pack exists: WordPress loads it, the plugin does nothing');
unlink($pack);

$GLOBALS['wp_version'] = '6.8';
check(wpussc_load_bundled_translations() === false && $GLOBALS['wpussc_loaded'] === array(), 'WordPress 6.8+: WordPress loads the bundled files itself');
$GLOBALS['wp_version'] = '7.1-RC1';
check(wpussc_load_bundled_translations() === false, 'a release candidate of a newer version is handled like the release');

rmdir($lang_dir . '/plugins');
rmdir($lang_dir);
