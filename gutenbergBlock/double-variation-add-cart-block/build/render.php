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

if (!function_exists("wpussc_block_slice")) {
    /**
     * Limits a list attribute to the number of entries chosen in the editor.
     *
     * @param array  $attributes Block attributes.
     * @param string $list_key   Attribute holding the list.
     * @param string $count_key  Attribute holding the number of entries.
     * @param array  $fallback   Default list.
     * @return array
     */
    function wpussc_block_slice($attributes, $list_key, $count_key, $fallback)
    {
        $list = isset($attributes[$list_key]) && is_array($attributes[$list_key]) ? array_values($attributes[$list_key]) : $fallback;
        if (isset($attributes[$count_key]) && (int) $attributes[$count_key] > 0) {
            $list = array_slice($list, 0, (int) $attributes[$count_key]);
        }
        return $list;
    }
}
$wpussc_name = wpussc_tag_part(isset($attributes["productName"]) ? $attributes["productName"] : "");
if ($wpussc_name === "") {
    return;
}
$wpussc_price = wpussc_tag_price(isset($attributes["productPrice"]) ? $attributes["productPrice"] : 0);
$wpussc_var1 = wpussc_tag_variation(
    1,
    isset($attributes["variation1Name"]) ? $attributes["variation1Name"] : "Size",
    wpussc_block_slice($attributes, "variations1", "variation1Number", array("Small", "Medium", "Large"))
);
$wpussc_var2 = wpussc_tag_variation(
    2,
    isset($attributes["variation2Name"]) ? $attributes["variation2Name"] : "Color",
    wpussc_block_slice($attributes, "variations2", "variation2Number", array("Red", "Green", "Blue"))
);
$wpussc_tag = "[wp_cart:" . $wpussc_name . ":price:" . $wpussc_price . $wpussc_var1 . $wpussc_var2 . ":end]";
?>
<div <?php echo wp_kses_data(get_block_wrapper_attributes()); ?>>
    <?php echo wp_kses(wpussc_print_cart_action($wpussc_tag), wpussc_allowed_html()); ?>
</div>
