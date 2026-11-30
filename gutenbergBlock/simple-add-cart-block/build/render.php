<?php
/**
 * Server side rendering of the block.
 *
 * @package WP_Ultra_Simple_PayPal_Shopping_Cart
 * @see https://github.com/WordPress/gutenberg/blob/trunk/docs/reference-guides/block-api/block-metadata.md#render
 */

if (!defined("ABSPATH")) {
    exit;
}
$wpussc_name = wpussc_tag_part(isset($attributes["productName"]) ? $attributes["productName"] : "");
if ($wpussc_name === "") {
    return;
}
$wpussc_price = wpussc_tag_price(isset($attributes["productPrice"]) ? $attributes["productPrice"] : 0);
$wpussc_tag = "[wp_cart:" . $wpussc_name . ":price:" . $wpussc_price . ":end]";
?>
<div <?php echo wp_kses_data(get_block_wrapper_attributes()); ?>>
    <?php echo wp_kses(wpussc_print_cart_action($wpussc_tag), wpussc_allowed_html()); ?>
</div>
