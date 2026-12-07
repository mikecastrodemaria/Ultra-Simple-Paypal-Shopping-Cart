<?php
/**
 * Product wizard: tag building and the four steps.
 */

require __DIR__ . '/bootstrap.php';

function wpussc_activity_url()
{
    return '#';
}

require WPUSSC_ROOT . '/wpussc-wizard.php';

$t = &$GLOBALS['wpussc_test'];
$t['options'] = array('is_sandbox' => '1', 'cart_currency_symbol' => '$', 'cart_payment_currency' => 'USD');

// Tag building.
$base = array(
    'name' => 'Mug: "bleu" [x]', 'price' => '12,5', 'shipping' => '',
    'opt1_label' => '', 'opt1_choices' => '', 'opt1_priced' => '', 'opt2_label' => '', 'opt2_choices' => '',
);
$tag = wpussc_wizard_build_tag($base);
check($tag === '[wp_cart:Mug "bleu" x:price:12.50:end]', "simple product: $tag");

$tag = wpussc_wizard_build_tag(array(
    'shipping' => '3', 'opt1_label' => 'Size', 'opt1_choices' => "Small\nMedium\r\n\nLarge",
    'opt2_label' => 'Color', 'opt2_choices' => "Red\nGreen",
) + $base);
check(
    $tag === '[wp_cart:Mug "bleu" x:price:12.50:shipping:3.00:var1[Size|Small|Medium|Large]:var2[Color|Red|Green]:end]',
    "two drop-down lists: $tag"
);

$priced = wpussc_wizard_build_tag(array(
    'opt1_label' => 'Size', 'opt1_choices' => "Small = 10\nLarge=15,5", 'opt1_priced' => '1',
    'opt2_label' => 'Color', 'opt2_choices' => 'Red',
) + $base);
check($priced === '[wp_cart:Mug "bleu" x:price:[Size|Small,10.00|Large,15.50]:var1[Color|Red]:end]', "list with a price per choice: $priced");

check(wpussc_wizard_parse_choices("Small\nLarge = x", true) === false, 'a priced choice without a valid price is refused');
check(
    wpussc_wizard_amount('abc') === null && wpussc_wizard_amount('-1') === null && wpussc_wizard_amount('1 200,50') === 1200.5,
    'amounts: text and negatives refused, "1 200,50" understood'
);

// The steps.
function submit($post)
{
    $_POST = $post;
    try {
        wpussc_wizard_handle();
    } catch (WPUSSC_Test_Redirect $redirect) {
        return $redirect->getMessage();
    }
    return 'no redirect';
}
function page()
{
    ob_start();
    wpussc_wizard_page();
    return ob_get_clean();
}
function state($key)
{
    $state = wpussc_wizard_get_state();
    return $state[$key];
}

check(strpos(page(), 'Step 1 of 4') !== false && strpos(page(), 'name="paypal_email"') !== false, 'step 1 is shown first');

submit(array('step' => '1', 'paypal_email' => 'nope', 'currency' => 'EUR', 'mode' => 'test'));
check(state('step') === 1 && strpos(page(), 'notice-error') !== false, 'a wrong PayPal e-mail keeps step 1 and shows an error');

submit(array('step' => '1', 'paypal_email' => 'shop@example.com', 'currency' => 'EUR', 'mode' => 'live'));
check(
    $t['options']['cart_paypal_email'] === 'shop@example.com' && $t['options']['cart_payment_currency'] === 'EUR'
    && $t['options']['cart_currency_symbol'] === '€' && $t['options']['is_sandbox'] === '0' && state('step') === 2,
    'step 1 saves the PayPal account, currency and mode'
);

submit(array('step' => '2', 'name' => 'T-shirt', 'price' => 'abc', 'shipping' => ''));
check(state('step') === 2 && state('error') !== '', 'a wrong price is refused');

$product = array('step' => '2', 'name' => 'T-shirt', 'price' => '19,90', 'shipping' => '4', 'description' => "Coton bio.\n\nLavable.");
submit($product);
check(state('step') === 3 && strpos(page(), 'Step 3 of 4') !== false, 'step 2 accepts a valid product');

submit(array('step' => '3', 'opt1_label' => 'Taille', 'opt1_choices' => '', 'opt2_label' => '', 'opt2_choices' => ''));
check(state('step') === 3, 'a list with a name but no choice is refused');

submit(array('step' => '3', 'opt1_label' => 'Taille', 'opt1_choices' => "S\nM\nL", 'opt2_label' => '', 'opt2_choices' => '', 'wpussc_back' => 'Back'));
check(state('step') === 2 && state('opt1_choices') === "S\nM\nL", '"Back" keeps what was typed');

submit($product);
submit(array('step' => '3', 'opt1_label' => 'Taille', 'opt1_choices' => "S\nM\nL", 'opt2_label' => 'Couleur', 'opt2_choices' => "Noir\nBlanc"));
$review = page();
check(
    strpos($review, 'Step 4 of 4') !== false
    && strpos($review, '[wp_cart:T-shirt:price:19.90:shipping:4.00:var1[Taille|S|M|L]:var2[Couleur|Noir|Blanc]:end]') !== false
    && strpos($review, 'name="cart_page"') !== false,
    'the review step shows the tag and offers to create the cart page'
);

$redirect = submit(array('step' => '4', 'status' => 'draft', 'cart_page' => '1'));
$posts    = $t['posts'];
check(
    count($posts) === 2 && $posts[0]['post_status'] === 'draft' && $posts[0]['post_title'] === 'T-shirt'
    && strpos($posts[0]['post_content'], '<p>Coton bio.</p>') !== false
    && strpos($posts[0]['post_content'], '[wp_cart:T-shirt:price:19.90') !== false,
    'the product page is created as a draft with the description and the tag'
);
check(
    $posts[1]['post_content'] === "<!-- wp:shortcode -->\n[show_wp_shopping_cart]\n<!-- /wp:shortcode -->"
    && $t['options']['cart_checkout_page_url'] === 'https://shop.test/?p=12'
    && strpos($redirect, 'wpussc_created=11') !== false && empty($t['transients']),
    'the cart page is created, the wizard is reset and the result is shown'
);

submit(array('step' => '2', 'name' => 'X', 'price' => '1', 'wpussc_restart' => 'Start over'));
check(state('step') === 1, '"Start over" goes back to step 1');
