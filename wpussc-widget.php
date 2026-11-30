<?php
/*
Supersonique Studio WPUSSC Widget
Version: v1.3.5
*/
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
	extract($args);
	$emptyCartAllowDisplay = get_option('wpus_shopping_cart_empty_hide');
	$cart_title = get_option('wp_cart_title');
	$cart_validation_url = get_option('cart_validate_url');

	if(empty($cart_title)) $cart_title = __("Shopping Cart", "wp-ultra-simple-paypal-shopping-cart");

	echo wp_kses_post( $before_widget );

	if(cart_not_empty()) {
		if(empty($cart_validation_url)) {
			echo wp_kses_post( $before_title ) . esc_html( $cart_title ) . wp_kses_post( $after_title );
			echo wp_kses( print_wpus_shopping_cart("paypal","widget"), wpussc_allowed_html() );
		} else {
			echo wp_kses_post( $before_title ) . esc_html( $cart_title ) . wp_kses_post( $after_title );
			echo wp_kses( print_wpus_shopping_cart("validate","widget"), wpussc_allowed_html() );
		}
	} elseif($emptyCartAllowDisplay == "") {
		echo wp_kses_post( $before_title ) . esc_html( $cart_title ) . wp_kses_post( $after_title );
		echo wp_kses( print_wpus_shopping_cart("paypal","widget"), wpussc_allowed_html() );
	}

	echo wp_kses_post( $after_widget );
}

//
add_action('init', 'widget_wp_paypal_shopping_cart_init');

?>