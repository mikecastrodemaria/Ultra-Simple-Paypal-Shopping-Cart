<?php

/**
Ultra Prod WPUSSC Functions
Version: v1.4.1
 */
/**
	This program is free software; you can redistribute it
	under the terms of the GNU General Public License version 2,
	as published by the Free Software Foundation.

	This program is distributed in the hope that it will be useful,
	but WITHOUT ANY WARRANTY; without even the implied warranty of
	MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
	GNU General Public License for more details.
 */

// Prevent direct access to this file
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Encodes special HTML characters to prevent XSS attacks
 * 
 * Part of jasonwoof utility functions for sanitizing and encoding data.
 * Converts &, <, and > characters to their HTML entity equivalents.
 * 
 * @param string $str The string to encode
 * @return string The HTML-encoded string
 */
function wpussc_enc_html($str)
{
	// Replace ampersand first to avoid double-encoding
	$str = str_replace('&', '&amp;', $str);
	// Replace less-than sign with HTML entity
	$str = str_replace('<', '&lt;', $str);
	// Replace greater-than sign with HTML entity
	$str = str_replace('>', '&gt;', $str);
	return $str;
}

/**
 * Encodes special characters for HTML attributes
 * 
 * Sanitizes strings that will be used as HTML attribute values by
 * encoding ampersands and quotes to prevent attribute injection.
 * 
 * @param string $str The string to encode for attribute use
 * @return string The attribute-safe encoded string
 */
function wpussc_enc_attr($str)
{
	// Replace ampersand with HTML entity
	$str = str_replace('&', '&amp;', $str);
	// Replace double quotes with HTML entity
	$str = str_replace('"', '&quot;', $str);
	return $str;
}

/**
 * Sanitizes and formats an integer string, defaulting to 1 if blank
 * 
 * Removes all non-digit characters, strips leading zeros, and returns
 * '1' as a fallback if the resulting string is empty.
 * 
 * @param string $str The string to format as integer
 * @return string The sanitized integer string (minimum value: '1')
 */
function wpussc_sanitize_quantity($str)
{
	// Remove all non-digits, then leading zeros
	$str = ltrim(preg_replace('|[^0-9]|', '', (string) $str), '0');

	// Default to 1 if no digits remain
	return $str === '' ? '1' : $str;
}

/**
 * Former name of wpussc_sanitize_quantity(), kept for themes calling it.
 *
 * @deprecated 6.0.0 Use wpussc_sanitize_quantity().
 * @param string $str The string to format as integer
 * @return string The sanitized integer string (minimum value: '1')
 */
function jasonwoof_format_int_1($str)
{
	return wpussc_sanitize_quantity($str);
}

/**
 * Formats and processes price values for display
 * 
 * Handles both numeric and string price values. For numeric values,
 * applies currency formatting using WordPress options. Sets locale
 * for monetary formatting and formats to 2 decimal places.
 * 
 * @param mixed $val The price value to format (float, int, or string)
 * @return string|mixed The formatted price or original value if not numeric
 */
function wpussc_do_price($val)
{
	// Check if value is numeric (float or integer)
	if (is_float($val) || is_int($val)) {
		// Get currency format from WordPress options
		$format = get_option('cart_payment_currency');
		// Set locale for monetary formatting
		setlocale(LC_MONETARY, $format);
		// Format price to 2 decimal places with dot separator
		$price = number_format($val, 2, '.', '');
	} else {
		// Return original value if not numeric
		$price = $val;
	}

	return $price;
}

/**
 * Handler for always showing the shopping cart
 * 
 * WordPress shortcode handler that displays the shopping cart
 * regardless of its contents.
 * 
 * @param array $atts Shortcode attributes (unused)
 * @return string The shopping cart HTML output
 */
function wpussc_always_show_cart_handler($atts)
{
	return wpussc_print_shopping_cart();
}

/**
 * Conditional shopping cart display handler
 * 
 * Shows the shopping cart with PayPal integration if cart contains items,
 * otherwise displays empty cart content.
 * 
 * @return string The shopping cart HTML or empty cart message
 */
function wpussc_show_shopping_cart_handler()
{
	// Ternary operator: show cart if not empty, otherwise show empty message
	$output = (wpussc_cart_not_empty()) ? wpussc_print_shopping_cart("paypal") : wpussc_get_the_empty_cart_content();
	return $output;
}

/**
 * Validation-focused shopping cart display handler
 * 
 * Shows the shopping cart in validation mode if cart contains items,
 * otherwise displays empty cart content.
 * 
 * @return string The shopping cart HTML in validation mode or empty cart message
 */
function wpussc_validate_shopping_cart_handler()
{
	// Ternary operator: show validation cart if not empty, otherwise show empty message
	$output = (wpussc_cart_not_empty()) ? wpussc_print_shopping_cart("validate") : wpussc_get_the_empty_cart_content();
	return $output;
}

/**
 * Processes content to replace shopping cart placeholder with actual cart
 * 
 * Searches for the HTML comment placeholder "<!--show-wp-shopping-cart-->"
 * in content and replaces it with the actual shopping cart HTML if the cart
 * is not empty. Also cleans up paragraph tags around HTML comments.
 * 
 * @param string $content The content to process
 * @return string The processed content with cart placeholder replaced
 */
function wpussc_shopping_cart_show($content)
{
	// Check if content contains the shopping cart placeholder comment
	if (strpos($content, "<!--show-wp-shopping-cart-->") !== FALSE) {
		// Only process if cart has items
		if (wpussc_cart_not_empty()) {
			// Remove paragraph tags wrapping HTML comments using regex
			$content = preg_replace('/<p>\s*<!--(.*)-->\s*<\/p>/i', "<!--$1-->", $content);
			// Define the placeholder text to search for
			$matchingText = '<!--show-wp-shopping-cart-->';
			// Get the actual shopping cart HTML
			$replacementText = wpussc_print_shopping_cart();
			// Replace placeholder with actual cart
			$content = str_replace($matchingText, $replacementText, $content);
		}
	}
	return $content;
}

/**
 * Resets the shopping cart by clearing all products and discount codes
 * 
 * Completely empties the shopping cart session data and removes any
 * applied discount codes and amounts. Handles both empty and populated carts.
 * 
 * @return void
 */
function wpussc_reset_cart()
{
	unset($_SESSION['ultraSimpleCart']);
	unset($_SESSION['wpussc_discount_code']);
	unset($_SESSION['wpussc_discount_amount']);
	unset($_SESSION['wpussc_order']);
}

/**
 * Converts a price value to a float
 *
 * Accepts a plain amount ("12.50") as well as the "Label,12.50" notation
 * submitted by price and shipping dropdowns.
 *
 * @param string|int|float $pricestr The price value to convert
 * @return float The price as a non negative float
 */
function wpussc_get_the_price($pricestr)
{
	if (is_int($pricestr) || is_float($pricestr)) {
		return max(0.0, (float) $pricestr);
	}

	$pricestr = (string) $pricestr;
	$pos = strrpos($pricestr, ',');
	if ($pos !== false && !is_numeric(str_replace(',', '.', $pricestr))) {
		// "Label,12.50": the amount follows the last comma
		$pricestr = substr($pricestr, $pos + 1);
	} else {
		// "12,50" typed with a decimal comma
		$pricestr = str_replace(',', '.', $pricestr);
	}

	return max(0.0, round((float) $pricestr, 2));
}

/**
 * Cleans and formats product names for better display
 * 
 * Processes product names containing variations in parentheses format.
 * Extracts the first variation option and replaces multiple variation
 * separators with a cleaner dash format for improved readability.
 * 
 * @param string $namestr The original product name string to clean
 * @return string The cleaned and formatted product name
 */
function wpussc_get_the_name($namestr)
{
	$namestr = (string) $namestr;

	// "Tee(Large,3.10)(fast,10.5)" becomes "Tee(Large - fast)": each variation
	// keeps its label only, the amount after the comma is not shown.
	$name = preg_replace_callback(
		'/\(([^()]*)\)/',
		function ($matched) {
			$parts = explode(',', $matched[1]);
			return '(' . trim($parts[0]) . ')';
		},
		$namestr
	);

	return str_replace(')(', ' - ', $name);
}

/**
 * Generates HTML content for empty shopping cart display
 * 
 * Creates a formatted empty cart message with optional custom text or image,
 * and includes a link back to the shop if configured. Respects the plugin
 * setting for whether to display empty cart content.
 * 
 * @return string|null The empty cart HTML content or null if display is disabled
 */
function wpussc_get_the_empty_cart_content()
{
	// Initialize output variable (redundant check for empty state)
	$output = (empty($output)) ? '' : $output;

	// Get plugin configuration options from WordPress
	$wp_cart_visit_shop_text = get_option('wp_cart_visit_shop_text');
	$empty_cart_text = get_option('wp_cart_empty_text');
	$emptyCartAllowDisplay = get_option('wpus_shopping_cart_empty_hide');

	// Start building the empty cart container
	$output .= '<div id="empty-cart">';

	// Add custom empty cart text or image if configured
	if (!empty($empty_cart_text)) {
		// Check if the text contains "http" to determine if it's an image URL
		if (preg_match("/http/", $empty_cart_text)) {
			// Display as image with proper escaping for security
			$output .= '<img src="' . esc_url($empty_cart_text) . '" alt="' . esc_attr($empty_cart_text) . '" />';
		} else {
			// Display as text with proper HTML escaping
			$output .= '<span class="empty-cart-text">' . esc_html($empty_cart_text) . '</span>';
		}
	}

	// Get shop page URL from options
	$cart_products_page_url = get_option('cart_products_page_url');

	// Add "visit shop" link if URL is configured
	if (!empty($cart_products_page_url)) {
		$output .= '<a rel="nofollow" href="' . esc_url($cart_products_page_url) . '">' . esc_html($wp_cart_visit_shop_text) . '</a>';
	}

	// Close the empty cart container
	$output .= '</div>';

	// Return content only if empty cart display is enabled
	if (!$emptyCartAllowDisplay) {
		return $output;
	}
}

/**
 * Generates affiliate tracking custom field for PayPal forms
 * 
 * Creates a hidden input field for affiliate tracking if the WP Affiliate Platform
 * plugin is active. Checks for affiliate ID in session first, then falls back
 * to cookies. Used for commission tracking in PayPal transactions.
 * 
 * @return string|null Hidden input HTML for affiliate tracking or null if no affiliate data
 */
function wpussc_cart_add_custom_field()
{
	// Check if WP Affiliate Platform plugin is installed and active
	if (function_exists('wp_aff_platform_install')) {
		$output = '';
		// First check for affiliate ID in session data
		if (!empty($_SESSION['ap_id'])) {
			// Create hidden input with session affiliate ID
			$output = '<input type="hidden" name="custom" value="' . esc_attr(sanitize_text_field($_SESSION['ap_id'])) . '" id="wp_affiliate" />';
		} elseif (isset($_COOKIE['ap_id'])) {
			// Fallback to cookie affiliate ID if session is empty
			$output = '<input type="hidden" name="custom" value="' . esc_attr(sanitize_text_field(wp_unslash($_COOKIE['ap_id']))) . '" id="wp_affiliate" />';
		}
		return $output;
	}
}

/**
 * Generates quantity display string for shopping cart items
 * 
 * Creates a formatted string showing the number of items in the cart
 * with proper pluralization. Uses configurable text strings from
 * WordPress options for customization.
 * 
 * @return string Formatted string indicating cart item quantity
 */
function wpusc_cart_item_qty()
{
	// Get the current number of items in cart
	$itemInCart = wpussc_cart_not_empty();
	// Get configurable text strings from WordPress options
	$itemQtyString = get_option('item_qty_string');
	$noItemInCartString = get_option('no_item_in_cart_string');

	// Build quantity string if cart has items
	if ($itemInCart > 0) {
		// Determine plural suffix based on quantity
		if ($itemInCart == 1) {
			$plural = "";
		} else {
			$plural = "s";
		}

		// Format string using sprintf with quantity and plural suffix
		$displayQtyString = sprintf($itemQtyString, $itemInCart, $plural);
	} else {
		// Use empty cart message when no items present
		$displayQtyString = $noItemInCartString;
	}

	return ($displayQtyString);
}

/**
 * Formats price with currency symbol according to specified order and locale
 * 
 * Takes a numeric price value and formats it with the provided currency symbol,
 * decimal separator, and positioning. Supports both prefix and suffix symbol
 * placement with proper number formatting.
 * 
 * @param float|string $price The price value to format
 * @param string $symbol The currency symbol (e.g., '$', '€', '£')
 * @param string $decimal The decimal separator character
 * @param string $defaultSymbolOrder Symbol position: "1" for prefix, "2" for suffix
 * @return string The formatted price with currency symbol
 */
function wpussc_print_payment_currency($price, $symbol, $decimal, $defaultSymbolOrder)
{
	// Ensure price is converted to float for consistent formatting
	$price = floatval($price);

	// Format price based on symbol position preference
	switch ($defaultSymbolOrder) {

		case "1":
			// Prefix: symbol before price (e.g., $10.99)
			$priceSymbol = $symbol . number_format($price, 2, $decimal, ',');
			break;

		case "2":
			// Suffix: symbol after price (e.g., 10.99$)
			$priceSymbol = number_format($price, 2, $decimal, ',') . $symbol;
			break;

		default:
			// Default to prefix format if order is not specified
			$priceSymbol = $symbol . number_format($price, 2, $decimal, ',');
	}

	return $priceSymbol;
	// Legacy code commented out: return $symbol.number_format($price, 2, $decimal, ',');
}

/**
 * Displays widget control interface for PayPal Shopping Cart widget
 * 
 * Outputs a simple instruction message directing users to configure
 * the plugin settings from the WordPress Settings menu. Used in the
 * WordPress widget administration interface.
 * 
 * @return void Directly echoes HTML content
 */
function wpussc_widget_control()
{
	// Display instructional message with internationalization support
	echo "<p>" . esc_html__("Set the Plugin Settings from the Settings menu", "wp-ultra-simple-paypal-shopping-cart") . "</p>";
}

/**
 * Initializes and registers the PayPal Shopping Cart widget
 * 
 * Sets up the WordPress widget with appropriate options and registers
 * both the widget display function and control interface. Configures
 * widget metadata including CSS class and description.
 * 
 * @return void Registers widget with WordPress
 */
function wpussc_widget_init()
{
	// Define widget configuration options
	$widget_options = array(
		'classname' => 'widget_wp_paypal_shopping_cart',
		'description' => __("Display the Ultra Simple PayPal Shopping Cart.", "wp-ultra-simple-paypal-shopping-cart")
	);

	// Register the main widget with WordPress
	wp_register_sidebar_widget('wp_paypal_shopping_cart_widgets', __("Ultra Simple PayPal Shopping Cart", "wp-ultra-simple-paypal-shopping-cart"), 'wpussc_show_widget', $widget_options);

	// Register the widget control interface
	wp_register_widget_control('wp_paypal_shopping_cart_widgets', __("Ultra Simple PayPal Shopping Cart", "wp-ultra-simple-paypal-shopping-cart"), 'wpussc_widget_control');
}

/**
 * Checks if shopping cart contains items and returns count
 * 
 * Examines the session-stored shopping cart to determine if it contains
 * any products. Returns the total number of items or 0 if cart is empty
 * or doesn't exist. Essential for conditional cart display logic.
 * 
 * @return int Number of items in the shopping cart (0 if empty)
 */
function wpussc_cart_not_empty()
{
	$count = 0;
	// Check if cart session exists and is a valid array
	if (isset($_SESSION['ultraSimpleCart']) && is_array($_SESSION['ultraSimpleCart'])) {
		// Count each item in the cart (not quantity, just unique items)
		foreach ($_SESSION['ultraSimpleCart'] as $item)
			$count++;
		return $count;
	} else {
		// Return 0 if cart doesn't exist or is not an array
		return 0;
	}
}

/**
 * Enqueues front-end CSS and JavaScript resources for the shopping cart
 * 
 * Loads the main plugin stylesheet. Called via WordPress wp_enqueue_scripts hook.
 * 
 * @return void Enqueues resources with WordPress
 */
function wuspsc_cart_css()
{
	// Enqueue main plugin stylesheet with version for cache busting
	wp_enqueue_style('wp_ultra_simple_shopping_cart_style', WUSPSC_PLUGIN_URL . 'wp_ultra_simple_shopping_cart_style.css', array(), WUSPSC_VERSION, 'all');

	// Product name building and quantity auto submit, loaded in the footer
	wp_enqueue_script('wpussc-cart', WUSPSC_PLUGIN_URL . 'js/wpussc-cart.js', array(), WUSPSC_VERSION, true);
	
	
}

/**
 * Enqueues admin-specific CSS and JavaScript resources for the shopping cart
 * 
 * Loads admin panel styling, smooth UI theme, and Ionicons for the WordPress
 * admin interface. Includes both the main admin stylesheet and jQuery UI
 * smooth theme for consistent styling. Called via admin_enqueue_scripts hook.
 * 
 * @return void Registers and enqueues admin resources with WordPress
 */
function wuspsc_admin_register_head_cart_css($hook_suffix = '')
{
	global $wpussc_options_page_hook;

	// Script of the settings page (tabs, discount code form), on that screen only.
	if (!empty($wpussc_options_page_hook) && $hook_suffix === $wpussc_options_page_hook) {
		wp_enqueue_script('wpussc-admin', WUSPSC_PLUGIN_URL . 'js/wpussc-admin.js', array('jquery', 'jquery-ui-tabs'), WUSPSC_VERSION, array('in_footer' => true));
	}

	// Register and enqueue main admin stylesheet
	wp_register_style('wp_ultra_simple_shopping_cart_admin_style', WUSPSC_PLUGIN_URL . 'wp_ultra_simple_shopping_cart_admin_style.css', array('dashicons'), WUSPSC_VERSION);
	wp_enqueue_style('wp_ultra_simple_shopping_cart_admin_style');

	// Register and enqueue jQuery UI smooth theme for consistent admin UI
	wp_register_style('wp_ultra_simple_shopping_cart_admin_themes_smoothness', WUSPSC_PLUGIN_URL . 'css/smooth-theme.min.css', false, '1.0.0');
	wp_enqueue_style('wp_ultra_simple_shopping_cart_admin_themes_smoothness');

	
}

// Add custom image size for product thumbnails if WordPress supports it
if (function_exists('add_image_size')) {
	// Register product thumbnail size: 64x64 pixels, cropped to exact dimensions
	add_image_size('wuspsc-product-thumb', 64, 64, true); //(cropped)
}

/**
 * WordPress Hooks Registration
 * 
 * Registers the plugin's CSS/JS enqueueing functions with appropriate WordPress hooks.
 * Uses wp_enqueue_scripts for front-end resources and admin_enqueue_scripts for admin panel.
 * 
 * @see https://codex.wordpress.org/Function_Reference/add_action
 */

// Hook front-end CSS/JS loading to wp_enqueue_scripts
add_action('wp_enqueue_scripts', 'wuspsc_cart_css');

// Hook admin CSS/JS loading to admin_enqueue_scripts
add_action('admin_enqueue_scripts', 'wuspsc_admin_register_head_cart_css');
