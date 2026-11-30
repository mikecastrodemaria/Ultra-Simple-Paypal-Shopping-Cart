<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}


class WPUSSC_Elementor_Shipping_Variation_Add_Cart_Widget extends \Elementor\Widget_Base
{

	public function get_name()
	{
		return 'shipping-variation-add-cart-widget';
	}

	public function get_title()
	{
		return esc_html__('Shipping variation add cart', 'wp-ultra-simple-paypal-shopping-cart');
	}

	public function get_icon()
	{
		return 'eicon-product-add-to-cart';
	}

	public function get_categories()
	{
		return ['general'];
	}

	public function get_keywords()
	{
		return ['shopping', 'cart', 'checkout', 'shipping', 'add', 'variation'];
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
			'product_name',
			[
				'label' => esc_html__('Product Name', 'wp-ultra-simple-paypal-shopping-cart'),
				'type' => \Elementor\Controls_Manager::TEXT,
				'placeholder' => esc_html__('Enter your product name', 'wp-ultra-simple-paypal-shopping-cart'),
			]
		);
		$this->add_control(
			'variation_name',
			[
				'label' => esc_html__('Variation Name', 'wp-ultra-simple-paypal-shopping-cart'),
				'type' => \Elementor\Controls_Manager::TEXT,
				'placeholder' => esc_html__('Enter your variation name', 'wp-ultra-simple-paypal-shopping-cart'),
			]
		);
		$this->add_control(
			'variations',
			[
				'label' => esc_html__('Variations', 'wp-ultra-simple-paypal-shopping-cart'),
				'type' => \Elementor\Controls_Manager::REPEATER,
				'fields' => [
					[
						'name' => 'variation',
						'label' => esc_html__('Variation', 'wp-ultra-simple-paypal-shopping-cart'),
						'type' => \Elementor\Controls_Manager::TEXT,
						'placeholder' => esc_html__('Enter your variation', 'wp-ultra-simple-paypal-shopping-cart'),
					],
					[
						'name' => 'variation_price',
						'label' => esc_html__('Variation Price', 'wp-ultra-simple-paypal-shopping-cart'),
						'type' => \Elementor\Controls_Manager::TEXT,
						'input_type' => 'number',
						'placeholder' => esc_html__('Enter your variation price', 'wp-ultra-simple-paypal-shopping-cart'),
					]
				],
			]
		);
		$this->add_control(
			'shippings',
			[
				'label' => esc_html__('Shippings', 'wp-ultra-simple-paypal-shopping-cart'),
				'type' => \Elementor\Controls_Manager::REPEATER,
				'fields' => [
					[
						'name' => 'shipping',
						'label' => esc_html__('Shipping', 'wp-ultra-simple-paypal-shopping-cart'),
						'type' => \Elementor\Controls_Manager::TEXT,
						'placeholder' => esc_html__('Enter your shipping', 'wp-ultra-simple-paypal-shopping-cart'),
					],
					[
						'name' => 'shipping_price',
						'label' => esc_html__('Shipping Price', 'wp-ultra-simple-paypal-shopping-cart'),
						'type' => \Elementor\Controls_Manager::TEXT,
						'input_type' => 'number',
						'placeholder' => esc_html__('Enter your shipping price', 'wp-ultra-simple-paypal-shopping-cart'),
					],
				],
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
		$prices = wpussc_tag_priced_list(isset($settings['variation_name']) ? $settings['variation_name'] : '', $this->pairs(isset($settings['variations']) ? $settings['variations'] : array(), 'variation', 'variation_price'));
		if ($prices === '') {
			return;
		}
		$shippings = wpussc_tag_priced_list(__('Shipping', 'wp-ultra-simple-paypal-shopping-cart'), $this->pairs(isset($settings['shippings']) ? $settings['shippings'] : array(), 'shipping', 'shipping_price'));
		echo wp_kses(wpussc_print_cart_action('[wp_cart:' . $name . ':price:' . $prices . ($shippings !== '' ? ':shipping:' . $shippings : '') . ':end]'), wpussc_allowed_html());
	}

	/**
	 * Returns one column of a repeater setting.
	 *
	 * @param array  $rows Repeater rows.
	 * @param string $key  Column key.
	 * @return array
	 */
	private function column($rows, $key)
	{
		$out = array();
		foreach ((array) $rows as $row) {
			$out[] = isset($row[$key]) ? $row[$key] : '';
		}
		return $out;
	}

	/**
	 * Returns label/price pairs from a repeater setting.
	 *
	 * @param array  $rows      Repeater rows.
	 * @param string $label_key Label column key.
	 * @param string $price_key Price column key.
	 * @return array
	 */
	private function pairs($rows, $label_key, $price_key)
	{
		$out = array();
		foreach ((array) $rows as $row) {
			$out[] = array(isset($row[$label_key]) ? $row[$label_key] : '', isset($row[$price_key]) ? $row[$price_key] : 0);
		}
		return $out;
	}


	protected function content_template()
	{
	}
}
