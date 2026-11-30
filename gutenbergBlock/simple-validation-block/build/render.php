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
?>
<div <?php echo wp_kses_data(get_block_wrapper_attributes()); ?>>
    <?php echo wp_kses(wpussc_validate_shopping_cart_handler(), wpussc_allowed_html()); ?>
</div>
