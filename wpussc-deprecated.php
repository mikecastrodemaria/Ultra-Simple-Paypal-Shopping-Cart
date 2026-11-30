<?php
/**
 * Deprecated function names, kept so that themes and snippets written for
 * older versions keep working. Each one forwards to its prefixed replacement.
 *
 * @package WP_Ultra_Simple_PayPal_Shopping_Cart
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- historical public names, kept as deprecated aliases for backward compatibility.

if (!function_exists('__UP_strtolower_utf8')) {
    /**
     * @deprecated 6.0.2 Use wpussc_strtolower_utf8().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function __UP_strtolower_utf8(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_strtolower_utf8()');
        return wpussc_strtolower_utf8(...$args);
    }
}

if (!function_exists('__UP_detect_language')) {
    /**
     * @deprecated 6.0.2 Use wpussc_detect_language().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function __UP_detect_language(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_detect_language()');
        return wpussc_detect_language(...$args);
    }
}

if (!function_exists('__UP_wp_load_scripts')) {
    /**
     * @deprecated 6.0.2 Use wpussc_load_admin_scripts().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function __UP_wp_load_scripts(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_load_admin_scripts()');
        return wpussc_load_admin_scripts(...$args);
    }
}

if (!function_exists('print_wpus_shopping_cart')) {
    /**
     * @deprecated 6.0.2 Use wpussc_print_shopping_cart().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function print_wpus_shopping_cart(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_print_shopping_cart()');
        return wpussc_print_shopping_cart(...$args);
    }
}

if (!function_exists('print_wp_cart_action')) {
    /**
     * @deprecated 6.0.2 Use wpussc_print_cart_action().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function print_wp_cart_action(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_print_cart_action()');
        return wpussc_print_cart_action(...$args);
    }
}

if (!function_exists('print_wp_cart_button_for_product')) {
    /**
     * @deprecated 6.0.2 Use wpussc_print_cart_button_for_product().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function print_wp_cart_button_for_product(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_print_cart_button_for_product()');
        return wpussc_print_cart_button_for_product(...$args);
    }
}

if (!function_exists('jasonwoof_enc_html')) {
    /**
     * @deprecated 6.0.2 Use wpussc_enc_html().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function jasonwoof_enc_html(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_enc_html()');
        return wpussc_enc_html(...$args);
    }
}

if (!function_exists('jasonwoof_enc_attr')) {
    /**
     * @deprecated 6.0.2 Use wpussc_enc_attr().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function jasonwoof_enc_attr(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_enc_attr()');
        return wpussc_enc_attr(...$args);
    }
}

if (!function_exists('do_price')) {
    /**
     * @deprecated 6.0.2 Use wpussc_do_price().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function do_price(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_do_price()');
        return wpussc_do_price(...$args);
    }
}

if (!function_exists('always_show_cart_handler')) {
    /**
     * @deprecated 6.0.2 Use wpussc_always_show_cart_handler().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function always_show_cart_handler(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_always_show_cart_handler()');
        return wpussc_always_show_cart_handler(...$args);
    }
}

if (!function_exists('show_wpus_shopping_cart_handler')) {
    /**
     * @deprecated 6.0.2 Use wpussc_show_shopping_cart_handler().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function show_wpus_shopping_cart_handler(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_show_shopping_cart_handler()');
        return wpussc_show_shopping_cart_handler(...$args);
    }
}

if (!function_exists('validate_wpus_shopping_cart_handler')) {
    /**
     * @deprecated 6.0.2 Use wpussc_validate_shopping_cart_handler().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function validate_wpus_shopping_cart_handler(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_validate_shopping_cart_handler()');
        return wpussc_validate_shopping_cart_handler(...$args);
    }
}

if (!function_exists('shopping_cart_show')) {
    /**
     * @deprecated 6.0.2 Use wpussc_shopping_cart_show().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function shopping_cart_show(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_shopping_cart_show()');
        return wpussc_shopping_cart_show(...$args);
    }
}

if (!function_exists('reset_wp_cart')) {
    /**
     * @deprecated 6.0.2 Use wpussc_reset_cart().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function reset_wp_cart(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_reset_cart()');
        return wpussc_reset_cart(...$args);
    }
}

if (!function_exists('get_the_price')) {
    /**
     * @deprecated 6.0.2 Use wpussc_get_the_price().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function get_the_price(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_get_the_price()');
        return wpussc_get_the_price(...$args);
    }
}

if (!function_exists('get_the_name')) {
    /**
     * @deprecated 6.0.2 Use wpussc_get_the_name().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function get_the_name(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_get_the_name()');
        return wpussc_get_the_name(...$args);
    }
}

if (!function_exists('get_the_empty_cart_content')) {
    /**
     * @deprecated 6.0.2 Use wpussc_get_the_empty_cart_content().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function get_the_empty_cart_content(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_get_the_empty_cart_content()');
        return wpussc_get_the_empty_cart_content(...$args);
    }
}

if (!function_exists('wp_cart_add_custom_field')) {
    /**
     * @deprecated 6.0.2 Use wpussc_cart_add_custom_field().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function wp_cart_add_custom_field(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_cart_add_custom_field()');
        return wpussc_cart_add_custom_field(...$args);
    }
}

if (!function_exists('print_payment_currency')) {
    /**
     * @deprecated 6.0.2 Use wpussc_print_payment_currency().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function print_payment_currency(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_print_payment_currency()');
        return wpussc_print_payment_currency(...$args);
    }
}

if (!function_exists('wp_paypal_shopping_cart_widget_control')) {
    /**
     * @deprecated 6.0.2 Use wpussc_widget_control().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function wp_paypal_shopping_cart_widget_control(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_widget_control()');
        return wpussc_widget_control(...$args);
    }
}

if (!function_exists('widget_wp_paypal_shopping_cart_init')) {
    /**
     * @deprecated 6.0.2 Use wpussc_widget_init().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function widget_wp_paypal_shopping_cart_init(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_widget_init()');
        return wpussc_widget_init(...$args);
    }
}

if (!function_exists('cart_not_empty')) {
    /**
     * @deprecated 6.0.2 Use wpussc_cart_not_empty().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function cart_not_empty(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_cart_not_empty()');
        return wpussc_cart_not_empty(...$args);
    }
}

if (!function_exists('show_wp_paypal_shopping_cart_widget')) {
    /**
     * @deprecated 6.0.2 Use wpussc_show_widget().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function show_wp_paypal_shopping_cart_widget(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_show_widget()');
        return wpussc_show_widget(...$args);
    }
}

if (!function_exists('show_wp_cart_options_page')) {
    /**
     * @deprecated 6.0.2 Use wpussc_show_options_page().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function show_wp_cart_options_page(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_show_options_page()');
        return wpussc_show_options_page(...$args);
    }
}

if (!function_exists('wp_cart_options_page')) {
    /**
     * @deprecated 6.0.2 Use wpussc_options_page().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function wp_cart_options_page(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_options_page()');
        return wpussc_options_page(...$args);
    }
}

if (!function_exists('wp_cart_options')) {
    /**
     * @deprecated 6.0.2 Use wpussc_options().
     *
     * @param mixed ...$args Arguments forwarded to the replacement.
     * @return mixed
     */
    function wp_cart_options(...$args)
    {
        _deprecated_function(__FUNCTION__, '6.0.2', 'wpussc_options()');
        return wpussc_options(...$args);
    }
}

// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound
