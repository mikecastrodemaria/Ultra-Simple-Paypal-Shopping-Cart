<?php
/**
 * Plugin Name: Ultra Simple PayPal Shopping Cart
 * Plugin URI: https://wordpress.org/plugins/wp-ultra-simple-paypal-shopping-cart/
 * Description: Add a shopping cart and "Add to cart" buttons to any post or page with a shortcode, a block or an Elementor widget, and let your customers pay with PayPal. Price, shipping and custom variations, discount codes, VAT, sandbox mode.
 * Version: 6.1.1
 * Requires at least: 6.2
 * Requires PHP: 7.2
 * Author: Ultra Prod SAS
 * Author URI: https://www.ultra-prod.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wp-ultra-simple-paypal-shopping-cart
 * Domain Path: /languages
 *
 * @package WP_Ultra_Simple_PayPal_Shopping_Cart
 * @author Ultra Prod SAS
 * @copyright 2011-2026 Mike Castro Demaria & Ultra Prod SAS
 * @license GPL-2.0-or-later
 */

/**
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 */

// Prevent direct access to this file
if (!defined('ABSPATH')) {
    exit;
}


/**
 * Tells whether this request may use the visitor's cart session.
 *
 * The cart only lives on the front end (plus the customer checkout form,
 * which posts to admin-post.php). Admin screens, AJAX, cron, REST API,
 * XML-RPC and WP-CLI requests never touch it, so no session is started there:
 * this keeps Site Health quiet (no "active PHP session" or loopback errors)
 * and avoids locking concurrent requests.
 *
 * A session is only started when the visitor already has one (session cookie)
 * or sends a form (POST), so plain browsing stays cacheable.
 *
 * @since 6.1.1
 * @return bool
 */
function wpussc_needs_session()
{
    // The customer checkout form posts to admin-post.php, where is_admin() is true:
    // it needs the visitor's cart, so resume the session for that action only.
    $script = isset($_SERVER["SCRIPT_NAME"]) ? basename(sanitize_text_field(wp_unslash($_SERVER["SCRIPT_NAME"]))) : "";
    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- routing only, the handler checks its nonce.
    $action = isset($_POST["action"]) ? sanitize_key(wp_unslash($_POST["action"])) : "";
    if ("admin-post.php" === $script && "wpussc_checkout_form" === $action) {
        return (bool) apply_filters("wpussc_needs_session", isset($_COOKIE[session_name()]));
    }

    if (
        is_admin() ||
        wp_doing_ajax() ||
        wp_doing_cron() ||
        (defined("WP_CLI") && WP_CLI) ||
        (defined("XMLRPC_REQUEST") && XMLRPC_REQUEST) ||
        (defined("REST_REQUEST") && REST_REQUEST)
    ) {
        return false;
    }

    // REST_REQUEST is defined after "init": detect REST URLs from the request itself.
    // The PayPal notification (IPN) is a POST from PayPal, not from a visitor: no cart there.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only routing check.
    if (isset($_GET["rest_route"]) || isset($_GET["wpussc_ipn"])) {
        return false;
    }
    $request_uri = isset($_SERVER["REQUEST_URI"]) ? sanitize_text_field(wp_unslash($_SERVER["REQUEST_URI"])) : "";
    $rest_prefix = "/" . trim(rest_get_url_prefix(), "/") . "/";
    if ($request_uri !== "" && strpos($request_uri, $rest_prefix) !== false) {
        return false;
    }

    $has_session_cookie = isset($_COOKIE[session_name()]);
    $is_post = isset($_SERVER["REQUEST_METHOD"]) && "POST" === strtoupper(sanitize_key(wp_unslash($_SERVER["REQUEST_METHOD"])));

    /**
     * Filters whether the cart session is started for this request.
     *
     * @since 6.1.1
     * @param bool $needs_session True when the cart may need the session.
     */
    return (bool) apply_filters("wpussc_needs_session", $has_session_cookie || $is_post);
}

/**
 * Starts the PHP session that stores the cart, only when the request needs it.
 *
 * @since 1.0.0
 * @since 6.1.1 Only starts on front-end requests that use the cart.
 * @return void
 */
function wuspsc_startsession()
{
    if (PHP_SESSION_NONE !== session_status() || headers_sent() || !wpussc_needs_session()) {
        return;
    }

    // Harden the session cookie before starting the session.
    if (PHP_VERSION_ID < 70300) {
        session_set_cookie_params(0, "/", "", is_ssl(), true);
    } else {
        session_set_cookie_params(array(
            "lifetime" => 0,
            "path"     => "/",
            "domain"   => "",
            "secure"   => is_ssl(),
            "httponly" => true,
            "samesite" => "Lax",
        ));
    }
    session_start();
}

/**
 * Writes and releases the session at the end of the request,
 * so other requests from the same visitor are not kept waiting.
 *
 * @since 6.1.1
 * @return void
 */
function wpussc_close_session()
{
    if (PHP_SESSION_ACTIVE === session_status()) {
        session_write_close();
    }
}
add_action("shutdown", "wpussc_close_session", 0);

// Hook the session start function to WordPress init action with priority 1
add_action("init", "wuspsc_startsession", 1);

/**
 * Adds a "Settings" link to the plugin's entry in the WordPress admin plugins list
 * 
 * This function modifies the action links array for this plugin to include
 * a direct link to the plugin's settings page, making it easier for users
 * to access the configuration options.
 * 
 * @since 1.0.0
 * @param array $links Array of existing plugin action links
 * @return array Modified array with settings link prepended
 */
function wuspsc_settings_link($links)
{
    // Link to the options page registered by wpussc_options_page()
    $settings_link =
        '<a href="' .
        esc_url(admin_url("options-general.php?page=" . rawurlencode(plugin_basename(WUSPSC_PLUGIN_DIR . "wpussc-option.php")))) .
        '">' .
        esc_html__("Settings", "wp-ultra-simple-paypal-shopping-cart") .
        "</a>";

    // Add settings link to the beginning of the links array
    array_unshift($links, $settings_link);
    array_unshift($links, '<a href="' . esc_url(wpussc_wizard_url()) . '">' . esc_html__("Add a product", "wp-ultra-simple-paypal-shopping-cart") . "</a>");
    return $links;
}

// Get the plugin basename and register the settings link filter
add_filter("plugin_action_links_" . plugin_basename(__FILE__), "wuspsc_settings_link");

/**
 * Plugin Constants Definition Section
 * 
 * These constants define essential plugin paths, URLs, and version information
 * used throughout the plugin. Each constant is only defined if it doesn't
 * already exist to prevent redefinition errors.
 */

// Plugin version constant - used for cache busting and compatibility checks
if (!defined("WUSPSC_VERSION")) {
    define("WUSPSC_VERSION", "6.1.1");
}

// Base URL for the plugin directory - used for including assets
if (!defined("WUSPSC_CART_URL")) {
    define("WUSPSC_CART_URL", plugins_url("", __FILE__));
}

// Physical path to the plugin directory - used for file includes
if (!defined("WUSPSC_PLUGIN_DIR")) {
    define("WUSPSC_PLUGIN_DIR", plugin_dir_path(__FILE__));
}

// Plugin basename - used for WordPress plugin identification
if (!defined("WUSPSC_PLUGIN_BASENAME")) {
    define("WUSPSC_PLUGIN_BASENAME", plugin_basename(__FILE__));
}

// Plugin directory name - extracted from basename
if (!defined("WUSPSC_PLUGIN_DIRNAME")) {
    define("WUSPSC_PLUGIN_DIRNAME", dirname(WUSPSC_PLUGIN_BASENAME));
}

// Plugin URL - used for linking to plugin resources
if (!defined("WUSPSC_PLUGIN_URL")) {
    define("WUSPSC_PLUGIN_URL", plugin_dir_url(__FILE__));
}

// Images directory URL - used for loading plugin images and icons
if (!defined("WUSPSC_PLUGIN_IMAGES_URL")) {
    define("WUSPSC_PLUGIN_IMAGES_URL", WUSPSC_PLUGIN_URL . "images/");
}

/**
 * Required Plugin Files
 * 
 * These files contain essential functions, options, widgets, and blocks
 * needed for the shopping cart functionality.
 */
require "up-function.php";        // Utility and helper functions
require "wpussc-function.php";    // Core shopping cart functions
require "wpussc-option.php";      // Plugin options and settings
require "wpussc-widget.php";      // WordPress widget functionality
require "wpussc-gblock.php";      // Gutenberg blocks and Elementor widgets
require "wpussc-discount.php";    // Discount code functionality
require "wpussc-form.php";        // Customer details form (3 steps checkout)
require "paypal.php";             // PayPal IPN listener
require "wpussc-dashboard.php";   // "Activity" tab: checklist, payment journal, contacts, privacy
require "wpussc-wizard.php";      // Product wizard
require "wpussc-deprecated.php"; // Deprecated function names (aliases)

/**
 * Creates the plugin tables when the plugin is activated.
 *
 * @since 6.0.0
 * @return void
 */
function wpussc_activate()
{
    wpussc_create_discount_table();
    wpussc_create_form_table();
}
register_activation_hook(__FILE__, "wpussc_activate");
register_deactivation_hook(__FILE__, "wpussc_unschedule_cleanup");

/**
 * Cart request security helpers
 *
 * Prices and shipping costs travel through the browser (hidden fields and
 * select options). To stop a visitor from editing them, every "Add to cart"
 * form carries a keyed signature (HMAC) of each allowed product/price/shipping
 * combination. A request whose values were not signed by this site is refused.
 */

/**
 * Signs one product / price / shipping combination.
 *
 * @since 6.0.0
 * @param string $product  Base product name (without variations).
 * @param string $price    Price value exactly as submitted by the form.
 * @param string $shipping Shipping value exactly as submitted by the form.
 * @return string Hex encoded signature.
 */
function wpussc_sign($product, $price, $shipping)
{
    $data = implode("|", [
        sanitize_text_field((string) $product),
        sanitize_text_field((string) $price),
        sanitize_text_field((string) $shipping),
    ]);
    return hash_hmac("sha256", $data, wp_salt("auth"));
}

/**
 * Builds the hidden signature field of an "Add to cart" form.
 *
 * @since 6.0.0
 * @param string $product   Base product name.
 * @param array  $prices    Every price value the form can submit.
 * @param array  $shippings Every shipping value the form can submit ("" when none).
 * @return string HTML of the hidden field.
 */
function wpussc_signature_field($product, $prices, $shippings = [""])
{
    if (empty($shippings)) {
        $shippings = [""];
    }
    $signatures = [];
    foreach ((array) $prices as $price) {
        foreach ((array) $shippings as $shipping) {
            $signatures[] = wpussc_sign($product, $price, $shipping);
        }
    }
    return '<input type="hidden" name="wpussc_sig" value="' .
        esc_attr(implode(",", array_unique($signatures))) .
        '" >';
}

/**
 * Builds the hidden nonce field shared by every cart form.
 *
 * @since 6.0.0
 * @return string HTML of the hidden field.
 */
function wpussc_nonce_field()
{
    return '<input type="hidden" name="_wpnonce" value="' .
        esc_attr(wp_create_nonce("wpussc_cart_action")) .
        '" >';
}

/**
 * Reads a text value from the current POST request.
 *
 * Only called once the cart nonce has been checked by wpussc_handle_requests().
 *
 * @since 6.0.0
 * @param string $key Field name.
 * @return string Sanitized value, "" when missing.
 */
function wpussc_post($key)
{
    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in wpussc_handle_requests().
    if (!isset($_POST[$key]) || !is_scalar($_POST[$key])) {
        return "";
    }
    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in wpussc_handle_requests().
    return sanitize_text_field(wp_unslash($_POST[$key]));
}

/**
 * Tells whether the submitted product / price / shipping were signed by this site.
 *
 * @since 6.0.0
 * @param string $product  Base product name.
 * @param string $price    Submitted price value.
 * @param string $shipping Submitted shipping value.
 * @return bool
 */
function wpussc_verify_signature($product, $price, $shipping)
{
    /**
     * Filters whether "Add to cart" requests must carry a valid price signature.
     * Return false only if you build your own forms and accept that prices can be edited.
     *
     * @since 6.0.0
     * @param bool $required Default true.
     */
    if (!apply_filters("wpussc_require_price_signature", true)) {
        return true;
    }
    $expected = wpussc_sign($product, $price, $shipping);
    foreach (explode(",", wpussc_post("wpussc_sig")) as $candidate) {
        if (hash_equals($expected, trim($candidate))) {
            return true;
        }
    }
    return false;
}

/**
 * Lets wp_safe_redirect() reach the pages chosen in the plugin settings
 * (checkout page, "thank you" page), even when they live on another domain.
 *
 * @since 6.0.0
 * @param array $hosts Hosts WordPress accepts as redirect targets.
 * @return array
 */
function wpussc_allowed_redirect_hosts($hosts)
{
    foreach (["cart_return_from_paypal_url", "cart_checkout_page_url"] as $option) {
        $host = wp_parse_url((string) get_option($option), PHP_URL_HOST);
        if (!empty($host)) {
            $hosts[] = $host;
        }
    }
    return $hosts;
}
add_filter("allowed_redirect_hosts", "wpussc_allowed_redirect_hosts");

/**
 * Returns the HTML tags and attributes the cart and its forms are made of.
 * Used with wp_kses() wherever the plugin prints that markup itself.
 *
 * @since 6.0.0
 * @return array
 */
function wpussc_allowed_html()
{
    static $allowed = null;
    if ($allowed !== null) {
        return $allowed;
    }

    $common = ["id" => true, "class" => true, "style" => true, "title" => true, "aria-hidden" => true];
    $allowed = wp_kses_allowed_html("post");
    $allowed["form"] = $common + ["method" => true, "action" => true, "name" => true];
    $allowed["input"] = $common + [
        "type" => true, "name" => true, "value" => true, "size" => true, "alt" => true,
        "maxlength" => true, "required" => true, "autocomplete" => true, "tabindex" => true,
    ];
    $allowed["select"] = $common + ["name" => true];
    $allowed["option"] = ["value" => true, "selected" => true];
    $allowed["textarea"] = $common + ["name" => true, "maxlength" => true];
    $allowed["label"] = $common + ["for" => true];
    $allowed["fieldset"] = $common;
    $allowed["legend"] = $common;
    $allowed["button"] = $common + ["type" => true, "name" => true, "value" => true];
    $allowed["svg"] = [
        "class" => true, "xmlns" => true, "viewbox" => true, "width" => true, "height" => true,
        "fill" => true, "aria-hidden" => true, "focusable" => true,
    ];
    $allowed["path"] = ["d" => true];
    foreach (["table", "tr", "td", "th"] as $tag) {
        $allowed[$tag] = (isset($allowed[$tag]) ? $allowed[$tag] : []) + $common + ["colspan" => true];
    }

    return $allowed;
}

/**
 * Returns the cart stored in the visitor session.
 *
 * @since 6.0.0
 * @return array
 */
function wpussc_get_cart()
{
    // phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- written by this plugin only, after validation in wpussc_handle_requests().
    return isset($_SESSION["ultraSimpleCart"]) && is_array($_SESSION["ultraSimpleCart"])
        ? array_values($_SESSION["ultraSimpleCart"])
        : [];
    // phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
}

/**
 * Handles the customer coming back from PayPal:
 * empties the cart and sends the customer to the configured return page.
 *
 * @since 6.0.0
 * @return void
 */
function wpussc_handle_paypal_return()
{
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- PayPal return URL, it cannot carry a nonce and only empties the visitor's own cart.
    $is_return =
        !empty($_GET["merchant_return_link"]) ||
        (isset($_GET["mc_gross"]) && (float) sanitize_text_field(wp_unslash($_GET["mc_gross"])) > 0);
    // phpcs:enable WordPress.Security.NonceVerification.Recommended
    if (!$is_return) {
        return;
    }
    // Discount usage is counted by the PayPal IPN listener, once the payment is verified.
    wpussc_reset_cart();
    $return_url = get_option("cart_return_from_paypal_url");
    if (!empty($return_url)) {
        wp_safe_redirect(esc_url_raw($return_url));
        exit();
    }
}

/**
 * Handles every cart request: add, update quantity, remove.
 *
 * Runs on "init", once the session is open and WordPress pluggable functions
 * (nonces) are available.
 *
 * @since 6.0.0
 * @return void
 */
function wpussc_handle_requests()
{
    wpussc_handle_paypal_return();

    // phpcs:disable WordPress.Security.NonceVerification.Missing -- the nonce is verified right below.
    $is_add = !empty($_POST["addcart"]);
    $is_delete = !$is_add && !empty($_POST["delcart"]);
    $is_update = !$is_add && !empty($_POST["updateqty"]);
    $is_discount = !empty($_POST["wpussc_apply_discount"]);
    // phpcs:enable WordPress.Security.NonceVerification.Missing
    if (!$is_add && !$is_delete && !$is_update && !$is_discount) {
        return;
    }

    /**
     * Filters whether cart requests must carry a valid WordPress nonce.
     * Sites serving cart pages from a long lived full page cache can return false.
     *
     * @since 6.0.0
     * @param bool $required Default true.
     */
    if (apply_filters("wpussc_verify_cart_nonce", true)) {
        $nonce = isset($_POST["_wpnonce"]) ? sanitize_text_field(wp_unslash($_POST["_wpnonce"])) : "";
        if (!wp_verify_nonce($nonce, "wpussc_cart_action")) {
            $GLOBALS["wpussc_cart_error"] = __(
                "Your session has expired, please reload the page and try again.",
                "wp-ultra-simple-paypal-shopping-cart"
            );
            // Make sure no cart action runs later in this request (discount form included).
            unset($_POST["wpussc_apply_discount"], $_POST["wpussc_discount_code"]);
            return;
        }
    }

    $products = wpussc_get_cart();
    $posted_product = wpussc_post("product");

    if ($is_add) {
        $base_name = wpussc_post("product_tmp");
        if ($base_name === "") {
            $base_name = $posted_product;
        }
        $raw_price = wpussc_post("price");
        $raw_shipping = wpussc_post("shipping");

        if ($base_name === "" || !wpussc_verify_signature($base_name, $raw_price, $raw_shipping)) {
            $GLOBALS["wpussc_cart_error"] = __(
                "This product could not be added to the cart, please reload the page and try again.",
                "wp-ultra-simple-paypal-shopping-cart"
            );
            return;
        }

        // The full name is the signed base name followed by the chosen variations: "Name(Red)(Large)".
        $variations = substr($posted_product, strlen($base_name));
        if (
            strpos($posted_product, $base_name) !== 0 ||
            ($variations !== "" && !preg_match('/^(\([^()]*\))+$/', $variations))
        ) {
            $posted_product = $base_name;
        }

        // Tell caching plugins that this visitor has a cart (6 hours).
        if (!headers_sent()) {
            setcookie("cart_in_use", "true", time() + 21600, "/", "", is_ssl(), true);
        }

        $quantity = (int) wpussc_sanitize_quantity(wpussc_post("quantity"));
        $quantity = max(1, min(9999, $quantity));

        $found = false;
        foreach ($products as $key => $item) {
            if ($item["name"] === $posted_product) {
                $products[$key]["quantity"] = min(9999, (int) $item["quantity"] + $quantity);
                $found = true;
                break;
            }
        }

        if (!$found) {
            $products[] = [
                "name" => $posted_product,
                "price" => wpussc_get_the_price($raw_price),
                "quantity" => $quantity,
                "shipping" => wpussc_get_the_price($raw_shipping),
                "cartLink" => esc_url_raw(wpussc_post("cartLink")),
                "item_number" => wpussc_post("item_number"),
            ];
        }

        sort($products);
        $_SESSION["ultraSimpleCart"] = $products;

        if (get_option("wpus_shopping_cart_auto_redirect_to_checkout_page")) {
            $checkout_url = get_option("cart_checkout_page_url");
            if (empty($checkout_url)) {
                $GLOBALS["wpussc_cart_error"] = __(
                    "Shopping Cart Configuration Error! You must specify a value in the 'Checkout Page URL' field for the automatic redirection feature to work!",
                    "wp-ultra-simple-paypal-shopping-cart"
                );
            } else {
                wp_safe_redirect(esc_url_raw($checkout_url));
                exit();
            }
        }
        return;
    }

    if ($is_update) {
        $idx = absint(wpussc_post("idx"));
        $quantity = min(9999, absint(wpussc_post("quantity")));
        if (isset($products[$idx])) {
            // The row is identified by its position and double checked by its name.
            $name = wpussc_get_the_name($products[$idx]["name"]);
            if ($name === $posted_product && $quantity > 0) {
                $products[$idx]["quantity"] = $quantity;
            } elseif ($name === $posted_product) {
                unset($products[$idx]);
            }
        }
        $_SESSION["ultraSimpleCart"] = array_values($products);
        return;
    }

    if ($is_delete) {
        foreach ($products as $key => $item) {
            if ($item["name"] === $posted_product) {
                unset($products[$key]);
            }
        }
        $_SESSION["ultraSimpleCart"] = array_values($products);
    }
}
add_action("init", "wpussc_handle_requests", 5);

/**
 * Empties the cart when the customer lands on the "thank you" page, if the
 * matching option is enabled.
 *
 * @since 6.0.0
 * @return void
 */
function wpussc_reset_cart_on_return_page()
{
    if (!get_option("wpus_shopping_cart_reset_after_redirection_to_return_page")) {
        return;
    }
    $return_url = get_option("cart_return_from_paypal_url");
    if (empty($return_url) || !is_singular()) {
        return;
    }
    if (untrailingslashit($return_url) === untrailingslashit(get_permalink(get_queried_object_id()))) {
        wpussc_reset_cart();
    }
}
add_action("wp", "wpussc_reset_cart_on_return_page");

/**
 * Generates and displays the complete shopping cart interface
 * 
 * This is the main function that renders the shopping cart display including:
 * - Cart items with quantities and prices
 * - Discount code functionality
 * - Shipping calculations
 * - Tax calculations (VAT)
 * - Payment buttons (PayPal integration)
 * - Cart totals and subtotals
 * 
 * The function handles both single-step (direct PayPal) and two-step 
 * (validation then PayPal) checkout processes.
 * 
 * @since 1.0.0
 * @param string $step The checkout process step - "paypal" for direct checkout, "validate" for two-step
 * @param string $type The display context type - affects CSS classes applied to the cart
 * @return string Complete HTML markup for the shopping cart interface
 * 
 * @global object $plugin_dir_name WordPress plugin directory name
 * @global object $post Current WordPress post object
 */
function wpussc_print_shopping_cart($step = "paypal", $type = "page")
{
    global $plugin_dir_name;
    global $post;
    $output = empty($output) ? "" : $output;

    // Check if empty cart should be displayed
    $emptyCartAllowDisplay = get_option("wpus_shopping_cart_empty_hide");
    
    // Display empty cart message if cart is empty
    if (!wpussc_cart_not_empty()) {
        $output = (string) wpussc_get_the_empty_cart_content();
    }

    // Message set by wpussc_handle_requests() when a cart request was refused
    if (!empty($GLOBALS["wpussc_cart_error"])) {
        $output .=
            '<p class="wpussc-cart-error error-message">' .
            esc_html($GLOBALS["wpussc_cart_error"]) .
            "</p>";
    }

    $cart_items = wpussc_get_cart();
    $nonce_field = wpussc_nonce_field();
    $discount_applied = 0;
    $discount_code = "";

    /**
     * Retrieve Plugin Configuration Settings
     * 
     * These settings control various aspects of cart behavior,
     * appearance, and payment processing.
     */
    $admin_email = get_bloginfo("admin_email");
    $wp_use_aff_platform = get_option("wp_use_aff_platform");
    $cart_payment_currency = get_option("cart_payment_currency");
    $cart_currency_symbol = get_option("cart_currency_symbol");
    $cart_paypal_email = get_option("cart_paypal_email");
    $cart_validate_url = get_option("cart_validate_url");
    $display_vat = get_option("display_vat");

    // Set default values with fallbacks
    $email = !empty($admin_email) ? $admin_email : "";
    $use_affiliate_platform = !empty($wp_use_aff_platform)
        ? $wp_use_aff_platform
        : "";
    $defaultCurrency = !empty($cart_payment_currency)
        ? $cart_payment_currency
        : "";
    $defaultSymbol = !empty($cart_currency_symbol)
        ? $cart_currency_symbol
        : "";
    $defaultEmail = !empty($cart_paypal_email) ? $cart_paypal_email : "";
    $cart_validation_url = !empty($cart_validate_url)
        ? $cart_validate_url
        : "";
    $display_vat = !empty($display_vat) ? $display_vat : "";

    // Initialize cart calculation variables
    $count = 1;
    $total_items = 0;
    $total = 0;
    $form = "";

    // Set currency defaults with internationalization fallbacks
    if (!empty($defaultCurrency)) {
        $paypal_currency = $defaultCurrency;
    } else {
        $paypal_currency = __("USD", "wp-ultra-simple-paypal-shopping-cart");
    }
    if (!empty($defaultSymbol)) {
        $paypal_symbol = $defaultSymbol;
    } else {
        $paypal_symbol = __('$', "wp-ultra-simple-paypal-shopping-cart");
    }

    if (!empty($defaultEmail)) {
        $email = $defaultEmail;
    }

    $decimal = ".";
    $urls = "";

    // Setup PayPal return URL
    $return = get_option("cart_return_from_paypal_url");

    if (!empty($return)) {
        $urls .=
            '<input type="hidden" name="return" value="' .
            esc_attr($return) .
            '" >';
    }

    // Setup PayPal notification URL for IPN (Instant Payment Notification)
    $notify = wpussc_get_ipn_url();

    if (!empty($notify)) {
        $urls .=
            '<input type="hidden" name="notify_url" value="' .
            esc_attr($notify) .
            '" >';
    }

    // Get cart title with fallback
    $wp_cart_title = get_option("wp_cart_title");
    $title = !empty($wp_cart_title)
        ? $wp_cart_title
        : __("Your Shopping Cart", "wp-ultra-simple-paypal-shopping-cart");

    // Apply CSS class based on display type
    if (!empty($type)) {
        $type_class = " " . $type;
    } else {
        $type_class = "";
    }

    // Start cart HTML container
    $output .=
        '<div class="shopping_cart' .
        esc_attr($type_class) .
        '" id="shopping_cart">';

    $wp_cart_update_quantity_text = get_option("wp_cart_update_quantiy_text");

    /**
     * Process Cart Items and Calculate Totals
     * 
     * This section iterates through all cart items to:
     * - Calculate subtotals and shipping costs
     * - Generate HTML for each cart item
     * - Prepare PayPal form data
     */
    if (!empty($cart_items)) {
        $output .= '<table style="width: 100%;">';

        $item_total_shipping = 0;
        $item_total_shipping = empty($item_total_shipping)
            ? 0
            : $item_total_shipping;

        // Display item count if not hidden in settings
        if (get_option("wpus_shopping_cart_items_in_cart_hide") == "") {
            $itemsInCart = count($cart_items);
            // Use proper singular/plural text based on item count
            $itemsInCartString = $itemsInCart > 1
                ? get_option("plural_items_text")
                : get_option("singular_items_text");

            $output .=
                '
        <tr id="item_in_cart">
        <th class="left" colspan="4">' .
                (int) $itemsInCart .
                " " .
                esc_html($itemsInCartString) .
                '</th>
        </tr>';
        }
        
        // Calculate totals by iterating through cart items
        foreach ($cart_items as $item) {
            $total += (int) $item["quantity"] * wpussc_get_the_price($item["price"]);

            $item_shipping = wpussc_get_the_price($item["shipping"]);
            $wpus_shopping_cart_shipping_per_items = get_option(
                "wpus_shopping_cart_shipping_per_items"
            );

            // Calculate shipping: per item or per item type
            if (!empty($wpus_shopping_cart_shipping_per_items)) {
                $item_total_shipping += (float) $item_shipping;
            } else {
                $item_total_shipping +=
                    (float) $item_shipping * (int) $item["quantity"];
            }

            $total_items += (int) $item["quantity"];
        }

        // Calculate final shipping cost with base shipping
        if ($item_total_shipping == 0) {
            $baseShipping = get_option("cart_base_shipping_cost");
            $postage_cost = $item_total_shipping + $baseShipping;
          } else {
              //$postage_cost = 0;
              $postage_cost = $item_total_shipping;
          }

          $cart_free_shipping_threshold = get_option(
              "cart_free_shipping_threshold"
          );
          if (
              !empty($cart_free_shipping_threshold) &&
              $total > $cart_free_shipping_threshold
          ) {
              $postage_cost = 0;
          }

          $output .=
              '
		<tr class="cart_labels">
			<th class="header-name">' .
              esc_html(get_option("item_name_text")) .
              '</th>
			<th class="header-qty">' .
              esc_html(get_option("qualtity_text")) .
              '</th>
			<th class="header-price">' .
              esc_html(get_option("price_text")) .
              '</th>
			<th class="header-del">&nbsp;</th>
		</tr>';

          $total_vat = 0;
          $output_name = empty($output_name) ? "" : $output_name;

          foreach ($cart_items as $item) {
              $price = wpussc_get_the_price($item["price"]);

              $name = wpussc_get_the_name($item["name"]);

              $wpus_display_link_in_cart = get_option(
                  "wpus_display_link_in_cart"
              );

              /* need improvement to the next version 4.3.8*/
              $wpus_display_thumbnail_in_cart = get_option(
                  "wpus_display_thumbnail_in_cart"
              );
              $wpus_thumbnail_in_cart_width = get_option(
                  "wpus_thumbnail_in_cart_width"
              );
              $wpus_thumbnail_in_cart_height = get_option(
                  "wpus_thumbnail_in_cart_height"
              );

              if (
                  empty($wpus_thumbnail_in_cart_width) ||
                  empty($wpus_thumbnail_in_cart_width)
              ) {
                  $wpus_thumbnail_in_cart_width = 32;
                  $wpus_thumbnail_in_cart_height = 32;
              }

              if (!empty($wpus_display_link_in_cart)) {
                  /* need improvement to the next version 4.3.8*/
                  if (empty($wpus_display_thumbnail_in_cart)) {
                      $product_thumbnail = get_the_post_thumbnail(
                          isset($post->ID) ? $post->ID : 0,
                          [
                              $wpus_thumbnail_in_cart_width,
                              $wpus_thumbnail_in_cart_height,
                          ],
                          ["class" => "marginleft product-thumb"]
                      );
                  } else {
                      $product_thumbnail = "";
                  }

                  $cartProductDisplayLink =
                      '<a href="' .
                      esc_url($item["cartLink"]) .
                      '">' .
                      $product_thumbnail .
                      esc_html($name) .
                      "</a>";
              } else {
                  $cartProductDisplayLink = esc_html($name);
              }

              $output_name =
                  "<input type=\"hidden\" name=\"product\" value=\"" .
                  esc_attr($name) .
                  "\" >";

              $pquantity = (int) $item["quantity"];
              $reload_title = esc_attr__("Update", "wp-ultra-simple-paypal-shopping-cart");
              $reload_icon = wpussc_icon("reload");
              $trash_icon = wpussc_icon("trash");
              $pname = esc_attr($item["name"]);
              $idx = (int) $count - 1;
              $output .=
                  "
			<tr id=\"cartcontent\" class=\"cartcontent\">
        <td class=\"cartLink\">{$cartProductDisplayLink}</td>
        <td class=\"center\">
          <form method=\"post\"  action=\"\" name='pcquantity' class=\"update-quantity-form\">
          
        <div class=\"div-quantity\"> 
          {$output_name}
          {$nonce_field}
          <input type=\"hidden\" name=\"idx\" value=\"{$idx}\" >
          <input type=\"hidden\" name=\"cquantity\" value=\"{$pquantity}\" >
          <input type=\"hidden\" name=\"updateqty\" value=\"1\" >
          <input class=\"iquantity\" type=\"text\" name=\"quantity\" value=\"{$pquantity}\" size=\"1\" >
          <button type=\"submit\" class=\"pinfo reload-button\" title=\"{$reload_title}\">
            {$reload_icon}
          </button>
        </div>
          </form>
        </td>
				<td class=\"left\">" .
                  wpussc_print_payment_currency(
                      $price * $item["quantity"],
                      $paypal_symbol,
                      $decimal,
                      get_option("cart_currency_symbol_order")
                  ) .
                  "</td>
				<td class=\"trash-cell\">
          <form method=\"post\" action=\"\" class='remove-item'>
              <input type=\"hidden\" name=\"product\" value=\"{$pname}\" >
              <input type=\"hidden\" name=\"delcart\" value=\"1\" >
              {$nonce_field}
              <button class=\"remove-button\" type=\"submit\" name=\"remove_item\" value=\"1\" title=\"" .
                  esc_attr(get_option("remove_text")) .
                  "\">
                  {$trash_icon}
              </button>
          </form>
        </td>
			</tr>
			";

              $item_number = !empty($item["item_number"])
                  ? esc_attr($item["item_number"])
                  : "item-{$count}";

              $form .=
                  "
				<input type=\"hidden\" name=\"item_name_{$count}\" value=\"" .
                  esc_attr($name) .
                  "\" >
				<input type=\"hidden\" name=\"amount_{$count}\" value='" .
                  esc_attr(number_format((float) $price, 2, ".", "")) .
                  "' >
				<input type=\"hidden\" name=\"quantity_{$count}\" value=\"" .
                  esc_attr($item["quantity"]) .
                  "\" >
				<input type=\"hidden\" name=\"item_number_{$count}\" value=\"" .
                  $item_number .
                  "\" >
			";

              $item_tax =
                  !empty($display_vat) && is_numeric($display_vat)
                      ? round(($price * $display_vat) / 100, 2)
                      : 0;
              if (!empty($item_tax)) {
                  $form .=
                      "<input type=\"hidden\" name=\"tax_{$count}\"  value=\"" .
                      esc_attr($item_tax) .
                      "\">";
                  $total_vat = $total_vat + $item_tax * $item["quantity"];
              }

              $count++;
          }

          if (!get_option("wpus_shopping_cart_use_profile_shipping")) {
              $postage_cost = number_format($postage_cost, 2);
              $form .=
                  "<input type=\"hidden\" name=\"shipping_1\" value='" .
                  esc_attr($postage_cost) .
                  "' >";
          }

          if (get_option("wpus_shopping_cart_collect_address")) {
              //force address collection
              $form .=
                  "<input type=\"hidden\" name=\"no_shipping\" value=\"2\" >";
          }
      }

      $count--;

      if ($count) {
          // Sous-total initial
          $output .=
              "
			<tr id=\"subrow\" class=\"subrow\">
				<td colspan=\"2\" class=\"subcell subcelllabel\">" .
              esc_html(get_option("subtotal_text")) .
              ": </td>
				<td colspan=\"2\" class=\"subcell left subcellamount\">" .
              wpussc_print_payment_currency(
                  $total,
                  $paypal_symbol,
                  $decimal,
                  get_option("cart_currency_symbol_order")
              ) .
              "</td></tr>";

          // Discount code section
          if (get_option("wpussc_discount_enabled")) {
              // The code comes from the discount form (nonce checked in
              // wpussc_handle_requests()) or from a previous page of the same visit.
              $submitted_code = wpussc_post("wpussc_apply_discount") !== ""
                  ? wpussc_post("wpussc_discount_code")
                  : "";
              $discount_code = $submitted_code !== ""
                  ? $submitted_code
                  : (isset($_SESSION["wpussc_discount_code"])
                      ? sanitize_text_field($_SESSION["wpussc_discount_code"])
                      : "");

              if ($discount_code !== "") {
                  // Always recomputed from the current cart: the amount is never trusted from the session.
                  $discount_result = wpussc_apply_discount(
                      $total,
                      $discount_code
                  );

                  if ($discount_result["valid"]) {
                      $discount_applied = (float) $discount_result["discount_amount"];
                      $_SESSION["wpussc_discount_code"] = $discount_code;
                      $total = $discount_result["total"];
                  } else {
                      unset($_SESSION["wpussc_discount_code"]);
                      $error_message = !empty($discount_result["message"])
                          ? $discount_result["message"]
                          : get_option("wpussc_discount_invalid_code_message");

                      $output .=
                          "<tr><td colspan=\"4\" class=\"error-message\">" .
                          esc_html($error_message) .
                          "</td></tr>";
                      $discount_code = "";
                  }
              }

              // Afficher le champ de saisie du code de réduction
              $output .=
                  "
          <tr id=\"discountcoderow\" class=\"discountcoderow\">
            <td colspan=\"4\">
              <form method=\"post\" action=\"\" class=\"discount-form\">
                {$nonce_field}
                <label for=\"wpussc_discount_code\">" .
                  esc_html(get_option("wpussc_discount_code_label")) .
                  ":</label>
                <input type=\"text\" name=\"wpussc_discount_code\" id=\"wpussc_discount_code\" value=\"" .
                  esc_attr($discount_code) .
                  "\" size=\"20\">
                <input type=\"submit\" name=\"wpussc_apply_discount\" value=\"" .
                  esc_attr(get_option("wpussc_discount_button_text")) .
                  "\" class=\"apply-discount-button\">
              </form>
            </td>
          </tr>";

              // Afficher la réduction appliquée si elle existe
              if ($discount_applied > 0) {
                  $output .=
                      "
        <tr id=\"discountrow\" class=\"discountrow\">
          <td colspan=\"2\" class=\"discountcell discountlabel\">" .
                      esc_html(get_option("wpussc_discount_label")) .
                      ": </td>
          <td colspan=\"2\" class=\"discountcell left discountamount\">-" .
                      wpussc_print_payment_currency(
                          $discount_applied,
                          $paypal_symbol,
                          $decimal,
                          get_option("cart_currency_symbol_order")
                      ) .
                      "</td>
        </tr>";
              }
          }

          // Frais d'expédition
          if ($postage_cost != 0) {
              $output .=
                  "<tr id=\"shiprow\" class=\"shiprow\">
				<td colspan=\"2\" class=\"shipcell shiplabel\">" .
                  esc_html(get_option("shipping_text")) .
                  ": </td>
				<td colspan=\"2\" class=\"shipcell left shipamount\">" .
                  wpussc_print_payment_currency(
                      $postage_cost,
                      $paypal_symbol,
                      $decimal,
                      get_option("cart_currency_symbol_order")
                  ) .
                  "</td></tr>";
          } elseif (
              $postage_cost == 0 &&
              get_option("display_free_shipping") == 1
          ) {
              $output .=
                  "<tr id=\"shiprow\" class=\"shiprow\">
				<td colspan=\"2\" class=\"shipcell shiplabel\">" .
                  esc_html(get_option("shipping_text")) .
                  ": </td>
				<td colspan=\"2\" class=\"shipcell left shipamount\">" .
                  __("Free", "wp-ultra-simple-paypal-shopping-cart") .
                  "</td></tr>";
          }

          if (!empty($display_vat) && is_numeric($display_vat)) {
              $vat = (($total - $postage_cost) * $display_vat) / 100;
              $vat_text = get_option("vat_text");

              $output .=
                  "
			<tr id=\"vatrow\" class=\"vatrow\">
				<td colspan=\"2\" class=\"vatcell vatlabel\">" .
                  esc_html($vat_text) .
                  " (" .
                  esc_html($display_vat) .
                  "%): </td>
				<td colspan=\"2\" class=\"vatcell left vatamount\">" .
                  wpussc_print_payment_currency(
                      $total_vat,
                      $paypal_symbol,
                      $decimal,
                      get_option("cart_currency_symbol_order")
                  ) .
                  "</td></tr>";

              $total = $total + $total_vat;
          }

          // Calcul du total final (avec réduction si applicable)
          $final_total = $total + $postage_cost;

          $output .= sprintf(
              "
   		<tr id=\"totalrow\" class=\"totalrow\">
   			<td colspan=\"2\" class=\"totalcel totallabel\">%s: </td>
   			<td colspan=\"2\" class=\"totalcel left totalamount\">%s</td>
   		</tr>
   		<tr id=\"ppcheckout\" class=\"ppcheckout\">
   			<td colspan=\"4\">",
              esc_html(get_option("total_text")),
              wpussc_print_payment_currency(
                  $final_total,
                  $paypal_symbol,
                  $decimal,
                  get_option("cart_currency_symbol_order")
              )
          );

          // Ajouter le montant de la réduction pour PayPal
          if ($discount_applied > 0) {
              $form .=
                  "<input type='hidden' name='discount_amount_cart' value='" .
                  esc_attr(number_format($discount_applied, 2, ".", "")) .
                  "'>";
          }

          // 1 or 2 step caddy
          switch ($step) {
              // 2 steps caddy with valication firsl
              case "validate":
                  $output .=
                      '<form action="' .
                      esc_url($cart_validation_url) .
                      '" method="post">' .
                      $form;
                  if ($count) {
                      $output .=
                          '<input type="submit" class="step_sub button-primary" name="validate" value="' .
                          esc_attr__(
                              "Proceed to Checkout &raquo;",
                              "wp-ultra-simple-paypal-shopping-cart"
                          ) .
                          '" >';
                  }
                  $output .= "</form>";
                  break;

              // 1 step with direct paypal submit
              case "paypal":
                  // base URL to play with PayPal
                  // https://www.sandbox.paypal.com/cgi-bin/webscr (paypal testing site)
                  // https://www.paypal.com/us/cgi-bin/webscr (paypal live site )
                  // just for information

                  //is the sandbox is activated
                  $is_sandbox =
                      get_option("is_sandbox") == "1" ? "sandbox." : "";

                  $language = wpussc_detect_language();

                  // checkout button default
                  $checkout_style = get_option("checkout_style");
                  if (empty($checkout_style)) {
                      $checkout_style = "wp_checkout_button";
                  }

                  // default use no text on button
                  $checkout_button_value = __("Checkout", "wp-ultra-simple-paypal-shopping-cart");

                  $css_id_checkout_style = "paypalbutton";
                  $css_class_checkout_style = "paypalbutton";

                  // use custom button ot not
                  if (get_option("use_custom_button") == "1") {
                      // add custom style + default paypalbutton calls for jQuery call
                      $css_id_checkout_style = $checkout_style;
                      $css_class_checkout_style =
                          "paypalbutton " . $checkout_style;

                      // use text on button
                      $custom_checkout_name = get_option("checkoutButtonName");
                      if (!empty($custom_checkout_name)) {
                          $checkout_button_value = $custom_checkout_name;
                      }
                  }
                  // qty display
                  $output .=
                      '<span class="pinfo" style="font-weight: bold; color: red;">' .
                      esc_html($wp_cart_update_quantity_text) .
                      "</span>";

                  // start the form to submit cart
                  $output .=
                      "<form action=\"https://www." .
                      $is_sandbox .
                      "paypal.com/cgi-bin/webscr\" method=\"post\">$form" .
                      wpussc_register_pending_order(
                          $final_total,
                          $paypal_currency,
                          $discount_applied > 0 ? $discount_code : ""
                      );

                  // all data sent to paypal
                  $output .=
                      $urls .
                      '<input type="hidden" name="business" value="' .
                      esc_attr($email) .
                      '"><input type="hidden" name="currency_code" value="' .
                      esc_attr($paypal_currency) .
                      '"><input type="hidden" name="cmd" value="_cart"><input type="hidden" name="upload" value="1"><input type="hidden" name="rm" value="2"><input type="hidden" name="mrb" value="DKBDRZGU62JYC"><input type="hidden" name="bn" value="UltraProdSAS_SI_ADHOC">';

                  if (!empty($vat)) {
                      $output .=
                          '<input type="hidden" name="tax_cart" value="' .
                          esc_attr($total_vat) .
                          '" >';
                  }

                  if ($use_affiliate_platform) {
                      $output .= wpussc_cart_add_custom_field();
                  }

                  // set the button
                  $output .=
                      '<input type="submit" id="' .
                      esc_attr($css_id_checkout_style) .
                      '" class="' .
                      esc_attr($css_class_checkout_style) .
                      '" name="checkout" value="' .
                      esc_attr($checkout_button_value) .
                      '" title="' .
                      esc_attr__(
                          "Make payments with PayPal - it's fast, free and secure!",
                          "wp-ultra-simple-paypal-shopping-cart"
                      ) .
                      '" >';

                  $output .= "</form>";
                  $output .= wpussc_reassurance_html();

                  // end the form to submit cart
                  break;
          }
      }

      $output .= "
   	</td></tr>
	</table></div>
	";

      return $output;
  }

/**
 * Splits a "[Label|Name,10|Name,20]" specification into its label and options.
 *
 * @since 6.0.0
 * @param string $spec Specification, with or without brackets.
 * @return array|false array("label" => string, "options" => array of array("name", "value")), false when $spec is a plain amount.
 */
function wpussc_parse_priced_spec($spec)
{
    $spec = trim((string) $spec);
    if (!preg_match('/^\[(.*)\]$/s', $spec, $m)) {
        return false;
    }
    $parts = explode("|", $m[1]);
    $label = trim(array_shift($parts));
    $options = [];
    foreach ($parts as $part) {
        $bits = array_map("trim", explode(",", $part));
        if ($bits[0] === "" || !isset($bits[1])) {
            continue;
        }
        // "Small,1.10" as well as the legacy "Small,1,10" notation.
        $amount = isset($bits[2]) ? $bits[1] . "." . $bits[2] : $bits[1];
        $options[] = ["name" => $bits[0], "value" => $bits[0] . "," . $amount];
    }
    return ["label" => $label, "options" => $options];
}

/**
 * Builds the HTML of one "Add to cart" form.
 *
 * @since 6.0.0
 * @param string $name       Product name.
 * @param string $price      Price, or a "[Label|Name,10|Name,20]" price variation.
 * @param string $shipping   Shipping cost, or a "[Label|Name,5|Name,9]" shipping variation, "" for none.
 * @param array  $variations List of array("label" => string, "values" => array) without price impact.
 * @return string Form HTML.
 */
function wpussc_build_add_to_cart_form($name, $price, $shipping = "", $variations = [])
{
    $name = trim((string) $name);
    $price = trim((string) $price);
    $shipping = trim((string) $shipping);

    if ($name === "" || $price === "") {
        return '<span class="wpussc-cart-error">' .
            esc_html__("Error: no price configured", "wp-ultra-simple-paypal-shopping-cart") .
            "</span>";
    }

    $inline = get_option("display_product_inline") == 1;
    $break = $inline ? " " : "<br/>";

    // Button label and style.
    $button_label = __("Add to Cart", "wp-ultra-simple-paypal-shopping-cart");
    $button_class = "";
    if (get_option("use_custom_button") == "1") {
        $custom_label = get_option("addToCartButtonName");
        if (!empty($custom_label)) {
            $button_label = $custom_label;
        }
        $custom_class = get_option("add_cartstyle");
        $button_class = " " . (!empty($custom_class) ? $custom_class : "wp_cart_button");
    }

    $html = "";
    if (get_option("display_product_name") == 1) {
        $html .= '<span class="product_name">' . esc_html($name) . ($inline ? " :" : "") . "</span>";
    }

    $html .=
        '<form method="post" class="wpus-cart-button-form ' .
        esc_attr(sanitize_html_class(wpussc_strtolower_utf8($name))) .
        '" action="">';

    if (get_option("display_quantity") == 1) {
        $html .=
            '<label class="lp-label quantity">' .
            esc_html(get_option("qualtity_text")) .
            ' :</label><input type="text" name="quantity" value="1" size="4" >' .
            $break;
    } else {
        $html .= '<input type="hidden" name="quantity" value="1" >';
    }

    // Variations without price impact.
    $index = 0;
    foreach ((array) $variations as $variation) {
        $values = isset($variation["values"]) ? array_filter(array_map("trim", (array) $variation["values"]), "strlen") : [];
        if (empty($values)) {
            continue;
        }
        $index++;
        $label = isset($variation["label"]) ? trim($variation["label"]) : "";
        $html .=
            '<label class="lv-label ' .
            esc_attr(sanitize_html_class(wpussc_strtolower_utf8($label))) .
            '">' .
            esc_html($label) .
            ' :</label><select class="sv-select variation' .
            $index .
            '" name="variation' .
            $index .
            '">';
        foreach ($values as $value) {
            $html .= '<option value="' . esc_attr($value) . '">' . esc_html($value) . "</option>";
        }
        $html .= "</select>" . $break;
    }

    $html .= '<input type="hidden" name="product" value="' . esc_attr($name) . '" >';

    // Price: fixed amount or dropdown.
    $price_values = [];
    $price_spec = wpussc_parse_priced_spec($price);
    if ($price_spec !== false && !empty($price_spec["options"])) {
        $html .=
            '<label class="lp-label ' .
            esc_attr(sanitize_html_class(wpussc_strtolower_utf8($price_spec["label"]))) .
            '">' .
            esc_html($price_spec["label"]) .
            ' :</label><select class="sp-select price" name="price">';
        foreach ($price_spec["options"] as $option) {
            $price_values[] = $option["value"];
            $html .= '<option value="' . esc_attr($option["value"]) . '">' . esc_html($option["name"]) . "</option>";
        }
        $html .= "</select>" . $break;
    } elseif ($price_spec === false) {
        $price_values[] = $price;
        $html .= '<input type="hidden" name="price" value="' . esc_attr($price) . '" >';
    } else {
        return '<span class="wpussc-cart-error">' .
            esc_html__("Error: no price configured", "wp-ultra-simple-paypal-shopping-cart") .
            "</span>";
    }

    // Shipping: none, fixed amount or dropdown.
    $shipping_values = [];
    $shipping_spec = wpussc_parse_priced_spec($shipping);
    if ($shipping_spec !== false && !empty($shipping_spec["options"])) {
        $html .=
            '<label class="vs-label ' .
            esc_attr(sanitize_html_class(wpussc_strtolower_utf8($shipping_spec["label"]))) .
            '">' .
            esc_html($shipping_spec["label"]) .
            ' :</label><select class="sv-select shipping" name="shipping">';
        foreach ($shipping_spec["options"] as $option) {
            $shipping_values[] = $option["value"];
            $html .= '<option value="' . esc_attr($option["value"]) . '">' . esc_html($option["name"]) . "</option>";
        }
        $html .= "</select>" . $break;
    } elseif ($shipping_spec === false && $shipping !== "" && (float) $shipping > 0) {
        $shipping_values[] = $shipping;
        $html .= '<input type="hidden" name="shipping" value="' . esc_attr($shipping) . '" >';
    }
    if (empty($shipping_values)) {
        $shipping_values[] = "";
    }

    $html .= '<input type="hidden" name="product_tmp" value="' . esc_attr($name) . '" >';

    $permalink = get_permalink();
    if (!empty($permalink)) {
        $html .= '<input type="hidden" name="cartLink" value="' . esc_url($permalink) . '" >';
    }

    $html .= '<input type="hidden" name="addcart" value="1" >';
    $html .= wpussc_signature_field($name, $price_values, $shipping_values);
    $html .= wpussc_nonce_field();
    $html .=
        '<input type="submit" class="vsubmit submit' .
        esc_attr($button_class) .
        '" name="add_to_cart" value="' .
        esc_attr($button_label) .
        '" >';
    $html .= "</form>";

    return $html;
}

/**
 * Replaces every [wp_cart:NAME:price:PRICE(:shipping:COST)(:var1[Label|a|b])...:end]
 * tag found in the content by an "Add to cart" form.
 *
 * Supported notations:
 * - [wp_cart:Name:price:10:end]
 * - [wp_cart:Name:price:10:shipping:5:end]
 * - [wp_cart:Name:price:[Size|Small,10|Large,20]:end]
 * - [wp_cart:Name:price:[Size|Small,10|Large,20]:shipping:[Shipping|Letter,2|Parcel,6]:end]
 * - [wp_cart:Name:price:10:var1[Color|Red|Blue]:var2[Size|S|M]:end]
 *
 * @since 1.0.0
 * @param string $content Post content.
 * @return string Content with the tags replaced.
 */
function wpussc_print_cart_action($content)
{
    if (strpos((string) $content, "[wp_cart:") === false) {
        return $content;
    }

    return preg_replace_callback(
        '#\[wp_cart:(.+?):end\]#s',
        function ($match) {
            $body = $match[1];

            // Variations without price impact: var1[Label|a|b].
            $variations = [];
            if (preg_match_all('#:var\d*\[([^\]]*)\]#', $body, $var_matches)) {
                foreach ($var_matches[1] as $var) {
                    $values = explode("|", $var);
                    $label = array_shift($values);
                    $variations[] = ["label" => $label, "values" => $values];
                }
                $body = preg_replace('#:var\d*\[[^\]]*\]#', "", $body);
            }

            if (!preg_match('#^(.*?):price:(.*?)(?::shipping:(.*))?$#s', $body, $parts)) {
                return $match[0];
            }

            // The editor may have turned quotes or dashes into entities.
            $name = wp_strip_all_tags(html_entity_decode($parts[1], ENT_QUOTES, "UTF-8"));
            $price = wp_strip_all_tags($parts[2]);
            $shipping = isset($parts[3]) ? wp_strip_all_tags($parts[3]) : "";

            return wpussc_build_add_to_cart_form($name, $price, $shipping, $variations);
        },
        $content
    );
}

/**
 * Returns an "Add to cart" form for a product. Meant to be called from theme templates.
 *
 * @since 1.0.0
 * @param string           $name     Product name.
 * @param string|int|float $price    Price, or a "[Label|Name,10|Name,20]" price variation.
 * @param string|int|float $shipping Shipping cost, or a "[Label|Name,5|Name,9]" shipping variation.
 * @return string Form HTML.
 */
function wpussc_print_cart_button_for_product($name, $price, $shipping = 0)
{
    return wpussc_build_add_to_cart_form($name, (string) $price, empty($shipping) ? "" : (string) $shipping);
}

/**
 * Returns an inline SVG icon. Icons are shipped with the plugin: nothing is
 * loaded from a third party server.
 *
 * @since 6.0.0
 * @param string $icon "reload" or "trash".
 * @return string SVG markup.
 */
function wpussc_icon($icon)
{
    $paths = [
        "reload" => '<path d="M12 5V2L7 6l5 4V7a5 5 0 1 1-5 5H5a7 7 0 1 0 7-7z"/>',
        "trash" => '<path d="M9 3h6l1 2h4v2H4V5h4l1-2zM6 9h12l-1 12H7L6 9zm4 2v8h1.5v-8H10zm2.5 0v8H14v-8h-1.5z"/>',
    ];
    if (!isset($paths[$icon])) {
        return "";
    }
    $legacy_class = $icon === "trash" ? "trash-button" : "reload-icon";
    return '<svg class="wpussc-icon ' .
        esc_attr($legacy_class) .
        '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="1em" height="1em" fill="currentColor" aria-hidden="true" focusable="false">' .
        $paths[$icon] .
        "</svg>";
}

/**
 * WordPress Hooks and Filters Registration
 * 
 * These hooks integrate the shopping cart functionality with WordPress:
 * - Content filters for processing shortcodes
 * - Shortcode registrations for various cart displays
 * - JavaScript includes for form processing
 */

// Register content filters to process cart shortcodes and display cart
add_filter("the_content", "wpussc_print_cart_action", 11);
add_filter("the_content", "wpussc_shopping_cart_show");

// Register shortcodes for different cart display modes
add_shortcode("show_wp_shopping_cart", "wpussc_show_shopping_cart_handler");
add_shortcode("show_wpus_shopping_cart", "wpussc_show_shopping_cart_handler");
add_shortcode(
    "validate_wp_shopping_cart",
    "wpussc_validate_shopping_cart_handler"
);
add_shortcode(
    "validate_wpus_shopping_cart",
    "wpussc_validate_shopping_cart_handler"
);
add_shortcode(
    "always_show_wpus_shopping_cart",
    "us_always_show_cart_handler"
);

