<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}


class WPUSSC_Elementor_Simple_Add_Cart_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'simple-add-cart-widget';
	}

	public function get_title() {
		return esc_html__( 'Simple add cart', 'wp-ultra-simple-paypal-shopping-cart' );
	}

	public function get_icon() {
		return 'eicon-product-add-to-cart';
	}

	public function get_categories() {
		return [ 'general' ];
	}

	public function get_keywords() {
		return [ 'shopping', 'cart', 'checkout', 'simple', 'add' ];
	}

	public function get_custom_help_url() {
		return 'https://wordpress.org/plugins/wp-ultra-simple-paypal-shopping-cart/';
	}

	protected function get_upsale_data() {
		return [];
	}

	protected function register_controls() {
		$this->start_controls_section(
			'product',
			[
				'label' => esc_html__( 'Product', 'wp-ultra-simple-paypal-shopping-cart' ),
				'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
			]
		);

		$this->add_control(
			'product_name',
			[
				'label' => esc_html__( 'Product Name', 'wp-ultra-simple-paypal-shopping-cart' ),
				'type' => \Elementor\Controls_Manager::TEXT,
				'placeholder' => esc_html__( 'Enter your product name', 'wp-ultra-simple-paypal-shopping-cart' ),
			]
		);
		$this->add_control(
			'product_price',
			[
				'label' => esc_html__( 'Product Price', 'wp-ultra-simple-paypal-shopping-cart' ),
				'type' => \Elementor\Controls_Manager::TEXT,
				'input_type' => 'number',
				'placeholder' => esc_html__( 'Enter your product price', 'wp-ultra-simple-paypal-shopping-cart' ),
			]
		);

		$this->end_controls_section();
	}

	protected function render()
	{
		$settings = $this->get_settings_for_display();
		$name = wpussc_tag_part(isset($settings['product_name']) ? $settings['product_name'] : '');
		if ($name === '') {
			return;
		}
		if (!isset($settings['product_price']) || $settings['product_price'] === '') {
			return;
		}
		$price = wpussc_tag_price($settings['product_price']);
		echo wp_kses(wpussc_print_cart_action('[wp_cart:' . $name . ':price:' . $price . ':end]'), wpussc_allowed_html());
	}


	protected function content_template() {}

}