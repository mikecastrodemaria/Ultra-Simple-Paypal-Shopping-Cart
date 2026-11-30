<?php
/**
 * Gutenberg blocks and Elementor widgets loader.
 *
 * @package WP_Ultra_Simple_PayPal_Shopping_Cart
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Registers every Gutenberg block shipped with the plugin.
 *
 * Each block lives in gutenbergBlock/<name>/build and is described by its block.json.
 *
 * @return void
 */
function wpussc_register_blocks()
{
    if (!function_exists('register_block_type')) {
        return;
    }

    $blocks = array(
        'simple-cart-block',
        'simple-add-cart-block',
        'simple-variation-add-cart-block',
        'double-variation-add-cart-block',
        'price-variation-add-cart-block',
        'shipping-variation-add-cart-block',
        'simple-validation-block',
        'simple-form-block',
    );

    foreach ($blocks as $block) {
        $dir = WUSPSC_PLUGIN_DIR . 'gutenbergBlock/' . $block . '/build';
        if (file_exists($dir . '/block.json')) {
            register_block_type($dir);
        }
    }
}
add_action('init', 'wpussc_register_blocks');

/**
 * Registers the Elementor widgets. Only runs when Elementor fires its own hook,
 * so nothing is loaded when Elementor is not active.
 *
 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
 * @return void
 */
function wpussc_register_elementor_widgets($widgets_manager)
{
    $widgets = array(
        'simple-cart'                 => 'WPUSSC_Elementor_Simple_Cart_Widget',
        'simple-add-cart'             => 'WPUSSC_Elementor_Simple_Add_Cart_Widget',
        'simple-variation-add-cart'   => 'WPUSSC_Elementor_Simple_Variation_Add_Cart_Widget',
        'double-variation-add-cart'   => 'WPUSSC_Elementor_Double_Variation_Add_Cart_Widget',
        'price-variation-add-cart'    => 'WPUSSC_Elementor_Price_Variation_Add_Cart_Widget',
        'shipping-variation-add-cart' => 'WPUSSC_Elementor_Shipping_Variation_Add_Cart_Widget',
        'simple-validation'           => 'WPUSSC_Elementor_Simple_Validation_Widget',
        'simple-form'                 => 'WPUSSC_Elementor_Simple_Form_Widget',
    );

    foreach ($widgets as $slug => $class) {
        $file = WUSPSC_PLUGIN_DIR . 'elementorWidgets/elementor-' . $slug . '-widget/widgets/' . $slug . '-widget.php';
        if (!file_exists($file)) {
            continue;
        }
        require_once $file;
        if (class_exists($class)) {
            $widgets_manager->register(new $class());
        }
    }
}
add_action('elementor/widgets/register', 'wpussc_register_elementor_widgets');

/**
 * Removes the characters used as delimiters by the [wp_cart:...] tag syntax
 * from a value coming from a block attribute or a widget setting.
 *
 * @param mixed $value Raw value.
 * @return string Value that is safe to embed in a cart tag.
 */
function wpussc_tag_part($value)
{
    $value = is_scalar($value) ? (string) $value : '';
    $value = sanitize_text_field($value);
    return trim(str_replace(array(':', '[', ']', '|'), ' ', $value));
}

/**
 * Formats a price coming from a block attribute or a widget setting.
 *
 * @param mixed $value Raw value.
 * @return string Price with a dot as decimal separator.
 */
function wpussc_tag_price($value)
{
    $value = is_scalar($value) ? str_replace(',', '.', (string) $value) : '0';
    return (string) round((float) $value, 2);
}

/**
 * Builds a simple variation list such as "var1[Size|Small|Large]".
 *
 * @param int    $index  Variation index (1, 2, ...).
 * @param string $label  Variation label.
 * @param array  $values Variation values.
 * @return string Tag fragment, empty when there is no usable value.
 */
function wpussc_tag_variation($index, $label, $values)
{
    $parts = array();
    foreach ((array) $values as $value) {
        $value = str_replace(',', ' ', wpussc_tag_part($value));
        if ($value !== '') {
            $parts[] = $value;
        }
    }
    if (empty($parts)) {
        return '';
    }
    $label = wpussc_tag_part($label);
    return ':var' . (int) $index . '[' . ($label !== '' ? $label : 'Option') . '|' . implode('|', $parts) . ']';
}

/**
 * Builds a priced list such as "[Size|Small,10|Large,20]" from label/price pairs.
 *
 * @param string $label Variation label.
 * @param array  $pairs List of array(label, price).
 * @return string Tag fragment, empty when there is no usable pair.
 */
function wpussc_tag_priced_list($label, $pairs)
{
    $parts = array();
    foreach ((array) $pairs as $pair) {
        if (!is_array($pair)) {
            continue;
        }
        $pair = array_values($pair);
        $name = str_replace(',', ' ', wpussc_tag_part(isset($pair[0]) ? $pair[0] : ''));
        if ($name === '') {
            continue;
        }
        $parts[] = $name . ',' . wpussc_tag_price(isset($pair[1]) ? $pair[1] : 0);
    }
    if (empty($parts)) {
        return '';
    }
    $label = wpussc_tag_part($label);
    return '[' . ($label !== '' ? $label : 'Option') . '|' . implode('|', $parts) . ']';
}
