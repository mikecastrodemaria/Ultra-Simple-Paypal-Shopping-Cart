<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}


class WPUSSC_Elementor_Simple_Form_Widget extends \Elementor\Widget_Base
{

	public function get_name()
	{
		return 'simple-form-widget';
	}

	public function get_title()
	{
		return esc_html__('Simple form', 'wp-ultra-simple-paypal-shopping-cart');
	}

	public function get_icon()
	{
		return 'eicon-product-description';
	}

	public function get_categories()
	{
		return ['general'];
	}

	public function get_keywords()
	{
		return ['shopping', 'form', 'checkout', 'simple', 'validation', "steps"];
	}

	public function get_custom_help_url()
	{
		return 'https://wordpress.org/plugins/wp-ultra-simple-paypal-shopping-cart/';
	}

	protected function get_upsale_data()
	{
		return [];
	}

	protected function register_controls()
	{
		$this->start_controls_section(
			'product',
			[
				'label' => esc_html__('Product', 'wp-ultra-simple-paypal-shopping-cart'),
				'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
			]
		);
		$this->add_control(
			'return_url',
			[
				'label' => esc_html__('Return URL', 'wp-ultra-simple-paypal-shopping-cart'),
				'type' => \Elementor\Controls_Manager::TEXT,
			]
		);
		$this->end_controls_section();
	}

	protected function render()
	{
		$settings = $this->get_settings_for_display();
		echo wp_kses(wpussc_render_checkout_form(isset($settings['return_url']) ? $settings['return_url'] : ''), wpussc_allowed_html());
	}


	protected function content_template()
	{
	}
}