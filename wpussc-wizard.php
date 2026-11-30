<?php
/**
 * Product wizard: four short screens that set up PayPal and create a product
 * page with its "Add to cart" button and optional drop-down choices.
 *
 * @package WP_Ultra_Simple_PayPal_Shopping_Cart
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Currencies offered by the wizard, with their symbol.
 *
 * @since 6.1.0
 * @return array
 */
function wpussc_wizard_currencies()
{
    return array(
        'EUR' => '€', 'USD' => '$', 'GBP' => '£', 'CHF' => 'CHF', 'CAD' => '$', 'AUD' => '$',
        'JPY' => '¥', 'SEK' => 'kr', 'NOK' => 'kr', 'DKK' => 'kr', 'PLN' => 'zł', 'CZK' => 'Kč',
        'MXN' => '$', 'BRL' => 'R$', 'NZD' => '$', 'SGD' => '$', 'HKD' => '$',
    );
}

/**
 * URL of the wizard.
 *
 * @since 6.1.0
 * @param array $args Query arguments to add.
 * @return string
 */
function wpussc_wizard_url($args = array())
{
    return add_query_arg($args, admin_url('options-general.php?page=wpussc-wizard'));
}

/**
 * Adds the wizard to the "Settings" menu.
 *
 * @since 6.1.0
 * @return void
 */
function wpussc_wizard_menu()
{
    add_options_page(
        __('Add a product', 'wp-ultra-simple-paypal-shopping-cart'),
        __('Ultra simple Cart: add a product', 'wp-ultra-simple-paypal-shopping-cart'),
        'manage_options',
        'wpussc-wizard',
        'wpussc_wizard_page'
    );
}
add_action('admin_menu', 'wpussc_wizard_menu');

/**
 * Answers of the current user, kept for a day between two screens.
 *
 * @since 6.1.0
 * @return array
 */
function wpussc_wizard_get_state()
{
    $state = get_transient('wpussc_wizard_' . get_current_user_id());
    $defaults = array(
        'step'         => 1,
        'error'        => '',
        'name'         => '',
        'price'        => '',
        'shipping'     => '',
        'description'  => '',
        'opt1_label'   => '',
        'opt1_choices' => '',
        'opt1_priced'  => '',
        'opt2_label'   => '',
        'opt2_choices' => '',
        'status'       => 'draft',
        'cart_page'    => '1',
        'created'      => 0,
    );
    return is_array($state) ? array_merge($defaults, $state) : $defaults;
}

/**
 * Saves the answers of the current user.
 *
 * @since 6.1.0
 * @param array $state Answers.
 * @return void
 */
function wpussc_wizard_set_state($state)
{
    set_transient('wpussc_wizard_' . get_current_user_id(), $state, DAY_IN_SECONDS);
}

/**
 * Removes the characters that have a meaning in the product tag.
 *
 * @since 6.1.0
 * @param string $text Text typed by the shop owner.
 * @return string
 */
function wpussc_wizard_clean($text)
{
    $text = str_replace(array('[', ']', '|', ':', ','), ' ', sanitize_text_field((string) $text));
    return trim(preg_replace('/\s+/', ' ', $text));
}

/**
 * Reads an amount typed with a comma or a dot.
 *
 * @since 6.1.0
 * @param string $text Amount as typed.
 * @return float|null Null when the text is not an amount.
 */
function wpussc_wizard_amount($text)
{
    $text = str_replace(array(' ', ','), array('', '.'), trim((string) $text));
    if ($text === '' || !is_numeric($text) || (float) $text < 0) {
        return null;
    }
    return round((float) $text, 2);
}

/**
 * Formats an amount for the product tag.
 *
 * @since 6.1.0
 * @param float $amount Amount.
 * @return string
 */
function wpussc_wizard_format($amount)
{
    return number_format((float) $amount, 2, '.', '');
}

/**
 * Reads the choices of a drop-down list, one per line. With prices, a line
 * reads "Choice = 12.50".
 *
 * @since 6.1.0
 * @param string $text   Lines typed by the shop owner.
 * @param bool   $priced Whether each choice carries its own price.
 * @return array|false List of array(label, price or null), false when a price is missing or invalid.
 */
function wpussc_wizard_parse_choices($text, $priced)
{
    $choices = array();
    foreach (preg_split('/\r\n|\r|\n/', (string) $text) as $line) {
        if (trim($line) === '') {
            continue;
        }
        $price = null;
        if ($priced) {
            $pos = strrpos($line, '=');
            if ($pos === false) {
                return false;
            }
            $price = wpussc_wizard_amount(substr($line, $pos + 1));
            $line = substr($line, 0, $pos);
            if ($price === null) {
                return false;
            }
        }
        $label = wpussc_wizard_clean($line);
        if ($label !== '') {
            $choices[] = array($label, $price);
        }
    }
    return $choices;
}

/**
 * Builds the product tag from the answers.
 *
 * @since 6.1.0
 * @param array $state Answers.
 * @return string "[wp_cart:...:end]"
 */
function wpussc_wizard_build_tag($state)
{
    $tag = '[wp_cart:' . wpussc_wizard_clean($state['name']) . ':price:';

    $opt1 = wpussc_wizard_parse_choices($state['opt1_choices'], !empty($state['opt1_priced']));
    $opt1_label = wpussc_wizard_clean($state['opt1_label']);
    $has_opt1 = $opt1_label !== '' && !empty($opt1);

    if ($has_opt1 && !empty($state['opt1_priced'])) {
        $parts = array();
        foreach ($opt1 as $choice) {
            $parts[] = $choice[0] . ',' . wpussc_wizard_format($choice[1]);
        }
        $tag .= '[' . $opt1_label . '|' . implode('|', $parts) . ']';
    } else {
        $tag .= wpussc_wizard_format((float) wpussc_wizard_amount($state['price']));
    }

    $shipping = wpussc_wizard_amount($state['shipping']);
    if ($shipping !== null && $shipping > 0) {
        $tag .= ':shipping:' . wpussc_wizard_format($shipping);
    }

    $number = 1;
    if ($has_opt1 && empty($state['opt1_priced'])) {
        $tag .= ':var' . $number . '[' . $opt1_label . '|' . implode('|', wp_list_pluck($opt1, 0)) . ']';
        $number++;
    }

    $opt2 = wpussc_wizard_parse_choices($state['opt2_choices'], false);
    $opt2_label = wpussc_wizard_clean($state['opt2_label']);
    if ($opt2_label !== '' && !empty($opt2)) {
        $tag .= ':var' . $number . '[' . $opt2_label . '|' . implode('|', wp_list_pluck($opt2, 0)) . ']';
    }

    return $tag . ':end]';
}

/**
 * Tells whether a published page already shows the cart.
 *
 * @since 6.1.0
 * @return bool
 */
function wpussc_wizard_has_cart_page()
{
    if ((string) get_option('cart_checkout_page_url') !== '') {
        return true;
    }
    $pages = get_posts(array(
        'post_type'      => 'page',
        'post_status'    => 'publish',
        's'              => 'show_wp_shopping_cart',
        'posts_per_page' => 1,
        'fields'         => 'ids',
    ));
    return !empty($pages);
}

/**
 * Handles the "Back" and "Continue" buttons of the wizard.
 *
 * @since 6.1.0
 * @return void
 */
function wpussc_wizard_handle()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You are not allowed to do this.', 'wp-ultra-simple-paypal-shopping-cart'), '', array('response' => 403));
    }
    check_admin_referer('wpussc_wizard');

    // phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce verified above by check_admin_referer(), the sniff does not follow closures.
    $read = function ($key) {
        return isset($_POST[$key]) && is_scalar($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
    };
    $read_lines = function ($key) {
        return isset($_POST[$key]) && is_scalar($_POST[$key]) ? sanitize_textarea_field(wp_unslash($_POST[$key])) : '';
    };
    // phpcs:enable WordPress.Security.NonceVerification.Missing

    $state = wpussc_wizard_get_state();
    $state['error'] = '';
    $step = max(1, min(4, absint($read('step'))));

    if ($read('wpussc_restart') !== '') {
        delete_transient('wpussc_wizard_' . get_current_user_id());
        wp_safe_redirect(wpussc_wizard_url());
        exit;
    }

    $back = $read('wpussc_back') !== '';

    if ($step === 1) {
        $email = sanitize_email($read('paypal_email'));
        $currency = strtoupper($read('currency'));
        $currencies = wpussc_wizard_currencies();
        if (!is_email($email)) {
            $state['error'] = __('Enter the e-mail address of your PayPal account.', 'wp-ultra-simple-paypal-shopping-cart');
        } else {
            update_option('cart_paypal_email', $email);
            update_option('is_sandbox', $read('mode') === 'live' ? '0' : '1');
            // The symbol is only replaced when the currency really changes.
            if (isset($currencies[$currency]) && $currency !== (string) get_option('cart_payment_currency')) {
                update_option('cart_payment_currency', $currency);
                update_option('cart_currency_symbol', $currencies[$currency]);
            }
        }
    } elseif ($step === 2) {
        $state['name'] = wpussc_wizard_clean($read('name'));
        $state['price'] = $read('price');
        $state['shipping'] = $read('shipping');
        $state['description'] = $read_lines('description');
        if (!$back) {
            if ($state['name'] === '') {
                $state['error'] = __('Give your product a name.', 'wp-ultra-simple-paypal-shopping-cart');
            } elseif (wpussc_wizard_amount($state['price']) === null) {
                $state['error'] = __('Enter the price as a number, for example 12.50.', 'wp-ultra-simple-paypal-shopping-cart');
            } elseif ($state['shipping'] !== '' && wpussc_wizard_amount($state['shipping']) === null) {
                $state['error'] = __('Enter the shipping cost as a number, or leave it empty.', 'wp-ultra-simple-paypal-shopping-cart');
            }
        }
    } elseif ($step === 3) {
        $state['opt1_label'] = wpussc_wizard_clean($read('opt1_label'));
        $state['opt1_choices'] = $read_lines('opt1_choices');
        $state['opt1_priced'] = $read('opt1_priced') !== '' ? '1' : '';
        $state['opt2_label'] = wpussc_wizard_clean($read('opt2_label'));
        $state['opt2_choices'] = $read_lines('opt2_choices');
        if (!$back) {
            $opt1 = wpussc_wizard_parse_choices($state['opt1_choices'], $state['opt1_priced'] !== '');
            if ($opt1 === false) {
                $state['error'] = __('With a price per choice, write each line as "Choice = price", for example "Large = 15".', 'wp-ultra-simple-paypal-shopping-cart');
            } elseif (($state['opt1_label'] === '') !== empty($opt1) || ($state['opt2_label'] === '') !== empty(wpussc_wizard_parse_choices($state['opt2_choices'], false))) {
                $state['error'] = __('A list needs both a name and at least one choice. Leave both empty if you do not need the list.', 'wp-ultra-simple-paypal-shopping-cart');
            }
        }
    } else {
        $state['status'] = $read('status') === 'publish' ? 'publish' : 'draft';
        $state['cart_page'] = $read('cart_page') !== '' ? '1' : '';
        if (!$back) {
            $content = '';
            if (trim($state['description']) !== '') {
                foreach (preg_split('/\n\s*\n/', trim($state['description'])) as $paragraph) {
                    $content .= "<!-- wp:paragraph -->\n<p>" . nl2br(esc_html(trim($paragraph))) . "</p>\n<!-- /wp:paragraph -->\n\n";
                }
            }
            $content .= "<!-- wp:shortcode -->\n" . wpussc_wizard_build_tag($state) . "\n<!-- /wp:shortcode -->";

            $page_id = wp_insert_post(array(
                'post_type'    => 'page',
                'post_status'  => $state['status'],
                'post_title'   => $state['name'],
                'post_content' => $content,
            ), true);

            if (is_wp_error($page_id)) {
                $state['error'] = $page_id->get_error_message();
            } else {
                if ($state['cart_page'] !== '' && !wpussc_wizard_has_cart_page()) {
                    $cart_id = wp_insert_post(array(
                        'post_type'    => 'page',
                        'post_status'  => 'publish',
                        'post_title'   => __('Cart', 'wp-ultra-simple-paypal-shopping-cart'),
                        'post_content' => "<!-- wp:shortcode -->\n[show_wp_shopping_cart]\n<!-- /wp:shortcode -->",
                    ));
                    if ($cart_id && !is_wp_error($cart_id)) {
                        update_option('cart_checkout_page_url', get_permalink($cart_id));
                    }
                }
                delete_transient('wpussc_wizard_' . get_current_user_id());
                wp_safe_redirect(wpussc_wizard_url(array('wpussc_created' => (int) $page_id)));
                exit;
            }
        }
    }

    if ($state['error'] === '') {
        $step = $back ? max(1, $step - 1) : min(4, $step + 1);
    }
    $state['step'] = $step;
    wpussc_wizard_set_state($state);

    wp_safe_redirect(wpussc_wizard_url());
    exit;
}
add_action('admin_post_wpussc_wizard', 'wpussc_wizard_handle');

/**
 * Displays the wizard.
 *
 * @since 6.1.0
 * @return void
 */
function wpussc_wizard_page()
{
    if (!current_user_can('manage_options')) {
        return;
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- page ID shown after the redirect, checked below.
    $created = isset($_GET['wpussc_created']) ? absint($_GET['wpussc_created']) : 0;
    $page = $created ? get_post($created) : null;

    echo '<div class="wrap wpussc-wizard"><h1>' . esc_html__('Add a product', 'wp-ultra-simple-paypal-shopping-cart') . '</h1>';

    if ($page && $page->post_type === 'page' && current_user_can('edit_post', $page->ID)) {
        ?>
        <div class="notice notice-success inline"><p>
            <?php
            echo esc_html($page->post_status === 'publish'
                ? __('Your product page is online.', 'wp-ultra-simple-paypal-shopping-cart')
                : __('Your product page is saved as a draft: nobody sees it until you publish it.', 'wp-ultra-simple-paypal-shopping-cart'));
            ?>
        </p></div>
        <p>
            <a class="button button-primary" href="<?php echo esc_url(get_edit_post_link($page->ID)); ?>"><?php esc_html_e('Edit the page (add a photo, a longer text)', 'wp-ultra-simple-paypal-shopping-cart'); ?></a>
            <a class="button" href="<?php echo esc_url($page->post_status === 'publish' ? get_permalink($page->ID) : get_preview_post_link($page->ID)); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('See the page', 'wp-ultra-simple-paypal-shopping-cart'); ?></a>
            <a class="button" href="<?php echo esc_url(wpussc_wizard_url()); ?>"><?php esc_html_e('Add another product', 'wp-ultra-simple-paypal-shopping-cart'); ?></a>
        </p>
        <p><?php esc_html_e('Next step: make a test purchase, then check that the payment shows up in the "Activity" tab of the settings.', 'wp-ultra-simple-paypal-shopping-cart'); ?>
            <a href="<?php echo esc_url(wpussc_activity_url()); ?>"><?php esc_html_e('Open the "Activity" tab', 'wp-ultra-simple-paypal-shopping-cart'); ?></a></p>
        </div>
        <?php
        return;
    }

    $state = wpussc_wizard_get_state();
    $step = (int) $state['step'];
    $titles = array(
        1 => __('Your PayPal account', 'wp-ultra-simple-paypal-shopping-cart'),
        2 => __('Your product', 'wp-ultra-simple-paypal-shopping-cart'),
        3 => __('Choices for the customer (optional)', 'wp-ultra-simple-paypal-shopping-cart'),
        4 => __('Check and create the page', 'wp-ultra-simple-paypal-shopping-cart'),
    );
    $symbol = (string) get_option('cart_currency_symbol');
    ?>
    <p class="wpussc-wizard-steps">
        <?php
        /* translators: 1: current step number, 2: number of steps. */
        echo esc_html(sprintf(__('Step %1$d of %2$d', 'wp-ultra-simple-paypal-shopping-cart'), $step, 4));
        ?>
    </p>
    <h2><?php echo esc_html($titles[$step]); ?></h2>
    <?php if ($state['error'] !== '') : ?>
        <div class="notice notice-error inline"><p><?php echo esc_html($state['error']); ?></p></div>
    <?php endif; ?>

    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="wpussc_wizard">
        <input type="hidden" name="step" value="<?php echo esc_attr($step); ?>">
        <?php wp_nonce_field('wpussc_wizard'); ?>
        <table class="form-table" role="presentation">
        <?php if ($step === 1) : ?>
            <?php $current = (string) get_option('cart_payment_currency'); ?>
            <tr>
                <th scope="row"><label for="wpussc-paypal-email"><?php esc_html_e('PayPal e-mail address', 'wp-ultra-simple-paypal-shopping-cart'); ?></label></th>
                <td><input type="email" class="regular-text" id="wpussc-paypal-email" name="paypal_email" value="<?php echo esc_attr(get_option('cart_paypal_email')); ?>" required>
                    <p class="description"><?php esc_html_e('The address you use to log in to PayPal. Payments are sent to this account.', 'wp-ultra-simple-paypal-shopping-cart'); ?></p></td>
            </tr>
            <tr>
                <th scope="row"><label for="wpussc-currency"><?php esc_html_e('Currency', 'wp-ultra-simple-paypal-shopping-cart'); ?></label></th>
                <td><select id="wpussc-currency" name="currency">
                    <?php if ($current !== '' && !isset(wpussc_wizard_currencies()[$current])) : ?>
                        <option value="<?php echo esc_attr($current); ?>" selected><?php echo esc_html($current); ?></option>
                    <?php endif; ?>
                    <?php foreach (wpussc_wizard_currencies() as $code => $sign) : ?>
                        <option value="<?php echo esc_attr($code); ?>" <?php selected($current, $code); ?>><?php echo esc_html($code . ' (' . $sign . ')'); ?></option>
                    <?php endforeach; ?>
                </select></td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Mode', 'wp-ultra-simple-paypal-shopping-cart'); ?></th>
                <td>
                    <label><input type="radio" name="mode" value="test" <?php checked(get_option('is_sandbox') == '1'); ?>> <?php esc_html_e('Test: no real money moves (needs a PayPal sandbox account)', 'wp-ultra-simple-paypal-shopping-cart'); ?></label><br>
                    <label><input type="radio" name="mode" value="live" <?php checked(get_option('is_sandbox') != '1'); ?>> <?php esc_html_e('Live: real payments', 'wp-ultra-simple-paypal-shopping-cart'); ?></label>
                </td>
            </tr>
        <?php elseif ($step === 2) : ?>
            <tr>
                <th scope="row"><label for="wpussc-name"><?php esc_html_e('Product name', 'wp-ultra-simple-paypal-shopping-cart'); ?></label></th>
                <td><input type="text" class="regular-text" id="wpussc-name" name="name" value="<?php echo esc_attr($state['name']); ?>" maxlength="120" required>
                    <p class="description"><?php esc_html_e('It becomes the title of the page and the name shown in the cart and in PayPal.', 'wp-ultra-simple-paypal-shopping-cart'); ?></p></td>
            </tr>
            <tr>
                <th scope="row"><label for="wpussc-price"><?php esc_html_e('Price', 'wp-ultra-simple-paypal-shopping-cart'); ?></label></th>
                <td><input type="text" class="small-text" id="wpussc-price" name="price" value="<?php echo esc_attr($state['price']); ?>" inputmode="decimal" required> <?php echo esc_html($symbol); ?></td>
            </tr>
            <tr>
                <th scope="row"><label for="wpussc-shipping"><?php esc_html_e('Shipping cost', 'wp-ultra-simple-paypal-shopping-cart'); ?></label></th>
                <td><input type="text" class="small-text" id="wpussc-shipping" name="shipping" value="<?php echo esc_attr($state['shipping']); ?>" inputmode="decimal"> <?php echo esc_html($symbol); ?>
                    <p class="description"><?php esc_html_e('Leave empty for a download, a service or free shipping.', 'wp-ultra-simple-paypal-shopping-cart'); ?></p></td>
            </tr>
            <tr>
                <th scope="row"><label for="wpussc-description"><?php esc_html_e('Short description', 'wp-ultra-simple-paypal-shopping-cart'); ?></label></th>
                <td><textarea class="large-text" rows="4" id="wpussc-description" name="description"><?php echo esc_textarea($state['description']); ?></textarea>
                    <p class="description"><?php esc_html_e('Optional. You can add photos and more text later, in the page editor.', 'wp-ultra-simple-paypal-shopping-cart'); ?></p></td>
            </tr>
        <?php elseif ($step === 3) : ?>
            <tr>
                <td colspan="2"><p><?php esc_html_e('A drop-down list lets the customer choose, for example a size or a colour. Skip this step if your product has no choice.', 'wp-ultra-simple-paypal-shopping-cart'); ?></p></td>
            </tr>
            <tr>
                <th scope="row"><label for="wpussc-opt1-label"><?php esc_html_e('First list: name', 'wp-ultra-simple-paypal-shopping-cart'); ?></label></th>
                <td><input type="text" class="regular-text" id="wpussc-opt1-label" name="opt1_label" value="<?php echo esc_attr($state['opt1_label']); ?>" maxlength="60" placeholder="<?php esc_attr_e('Size', 'wp-ultra-simple-paypal-shopping-cart'); ?>"></td>
            </tr>
            <tr>
                <th scope="row"><label for="wpussc-opt1-choices"><?php esc_html_e('First list: choices', 'wp-ultra-simple-paypal-shopping-cart'); ?></label></th>
                <td><textarea class="regular-text" rows="5" id="wpussc-opt1-choices" name="opt1_choices"><?php echo esc_textarea($state['opt1_choices']); ?></textarea>
                    <p class="description"><?php esc_html_e('One choice per line.', 'wp-ultra-simple-paypal-shopping-cart'); ?></p>
                    <label><input type="checkbox" name="opt1_priced" value="1" <?php checked($state['opt1_priced'], '1'); ?>> <?php esc_html_e('Each choice has its own price', 'wp-ultra-simple-paypal-shopping-cart'); ?></label>
                    <p class="description"><?php esc_html_e('In that case write each line as "Choice = price", for example "Large = 15". These prices replace the price of the previous step.', 'wp-ultra-simple-paypal-shopping-cart'); ?></p></td>
            </tr>
            <tr>
                <th scope="row"><label for="wpussc-opt2-label"><?php esc_html_e('Second list: name', 'wp-ultra-simple-paypal-shopping-cart'); ?></label></th>
                <td><input type="text" class="regular-text" id="wpussc-opt2-label" name="opt2_label" value="<?php echo esc_attr($state['opt2_label']); ?>" maxlength="60" placeholder="<?php esc_attr_e('Colour', 'wp-ultra-simple-paypal-shopping-cart'); ?>"></td>
            </tr>
            <tr>
                <th scope="row"><label for="wpussc-opt2-choices"><?php esc_html_e('Second list: choices', 'wp-ultra-simple-paypal-shopping-cart'); ?></label></th>
                <td><textarea class="regular-text" rows="4" id="wpussc-opt2-choices" name="opt2_choices"><?php echo esc_textarea($state['opt2_choices']); ?></textarea>
                    <p class="description"><?php esc_html_e('One choice per line.', 'wp-ultra-simple-paypal-shopping-cart'); ?></p></td>
            </tr>
        <?php else : ?>
            <tr>
                <th scope="row"><?php esc_html_e('Your product', 'wp-ultra-simple-paypal-shopping-cart'); ?></th>
                <td><strong><?php echo esc_html($state['name']); ?></strong>
                    <p class="description"><?php esc_html_e('This is the tag the page will contain. You can copy it into any other page or post to sell the same product there.', 'wp-ultra-simple-paypal-shopping-cart'); ?></p>
                    <p><code><?php echo esc_html(wpussc_wizard_build_tag($state)); ?></code></p></td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e('Product page', 'wp-ultra-simple-paypal-shopping-cart'); ?></th>
                <td>
                    <label><input type="radio" name="status" value="draft" <?php checked($state['status'], 'draft'); ?>> <?php esc_html_e('Save it as a draft, I will publish it after a look', 'wp-ultra-simple-paypal-shopping-cart'); ?></label><br>
                    <label><input type="radio" name="status" value="publish" <?php checked($state['status'], 'publish'); ?>> <?php esc_html_e('Put it online now', 'wp-ultra-simple-paypal-shopping-cart'); ?></label>
                </td>
            </tr>
            <?php if (!wpussc_wizard_has_cart_page()) : ?>
            <tr>
                <th scope="row"><?php esc_html_e('Cart page', 'wp-ultra-simple-paypal-shopping-cart'); ?></th>
                <td><label><input type="checkbox" name="cart_page" value="1" <?php checked($state['cart_page'], '1'); ?>> <?php esc_html_e('Also create the "Cart" page, where customers review their order and pay with PayPal', 'wp-ultra-simple-paypal-shopping-cart'); ?></label></td>
            </tr>
            <?php endif; ?>
        <?php endif; ?>
        </table>
        <p class="submit">
            <?php // The main button comes first so that the Enter key moves forward. ?>
            <input type="submit" class="button button-primary" name="wpussc_next" value="<?php echo esc_attr($step === 4 ? __('Create the page', 'wp-ultra-simple-paypal-shopping-cart') : __('Continue', 'wp-ultra-simple-paypal-shopping-cart')); ?>">
            <?php if ($step > 1) : ?>
                <input type="submit" class="button" name="wpussc_back" value="<?php esc_attr_e('Back', 'wp-ultra-simple-paypal-shopping-cart'); ?>" formnovalidate>
                <input type="submit" class="button-link wpussc-wizard-restart" name="wpussc_restart" value="<?php esc_attr_e('Start over', 'wp-ultra-simple-paypal-shopping-cart'); ?>" formnovalidate>
            <?php endif; ?>
        </p>
    </form>
    </div>
    <?php
}
