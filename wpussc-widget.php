<?php
/*
Supersonique Studio WPUSSC Widget
Version: v1.3.5
*/
// Prevent direct access to this file
if (!defined('ABSPATH')) {
    exit;
}

/*
	This program is free software; you can redistribute it
	under the terms of the GNU General Public License version 2,
	as published by the Free Software Foundation.

	This program is distributed in the hope that it will be useful,
	but WITHOUT ANY WARRANTY; without even the implied warranty of
	MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
	GNU General Public License for more details.
*/
function show_wp_paypal_shopping_cart_widget($args) {
	$args = wp_parse_args($args, array('before_widget' => '', 'after_widget' => '', 'before_title' => '', 'after_title' => ''));
	$cart_title = get_option('wp_cart_title');
	if (empty($cart_title)) {
		$cart_title = __("Shopping Cart", "wp-ultra-simple-paypal-shopping-cart");
	}

	// Nothing is displayed for an empty cart when the "hide empty cart" option is set.
	if (!cart_not_empty() && get_option('wpus_shopping_cart_empty_hide') != "") {
		return;
	}

	// With a "3 steps" URL configured, a filled cart leads to the validation step first.
	$step = (cart_not_empty() && !empty(get_option('cart_validate_url'))) ? "validate" : "paypal";

	echo wp_kses_post($args['before_widget']);
	echo wp_kses_post($args['before_title']) . esc_html($cart_title) . wp_kses_post($args['after_title']);
	echo wp_kses(print_wpus_shopping_cart($step, "widget"), wpussc_allowed_html());
	echo wp_kses_post($args['after_widget']);
}

//
add_action('init', 'widget_wp_paypal_shopping_cart_init');
