<?php
/**
 * Customer details form, the optional step between the cart and PayPal
 * (3 steps checkout). Available as a shortcode, a Gutenberg block and an
 * Elementor widget.
 *
 * @package WP_Ultra_Simple_PayPal_Shopping_Cart
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

// Default settings.
add_option('wpus_form_include_email', '1');
// Phone, address and message are off on new installs: ask for as little as
// possible, PayPal can collect the shipping address during the payment.
add_option('wpus_form_include_phone', '');
add_option('wpus_form_include_address', '');
add_option('wpus_form_include_message', '');
add_option('form_submission_email', '');

/**
 * Creates or updates the table storing the submitted forms.
 *
 * @since 6.0.0
 * @return void
 */
function wpussc_create_form_table()
{
    global $wpdb;

    $table_name = $wpdb->prefix . 'wpussc_form_submited';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        firstName tinytext NOT NULL,
        LastName tinytext NOT NULL,
        email text,
        phone text,
        msg text,
        street text,
        complement text,
        city text,
        zip text,
        country text,
        cart text,
        date_created datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);
    update_option('wpussc_form_db_version', '1');
}

/**
 * Makes sure the form table exists, also after an update without reactivation.
 *
 * @since 6.0.0
 * @return void
 */
function wpussc_maybe_create_form_table()
{
    if (get_option('wpussc_form_db_version') !== '1') {
        wpussc_create_form_table();
    }
}
add_action('admin_init', 'wpussc_maybe_create_form_table');

/**
 * Lists the cart content as readable lines, for the notification e-mail.
 *
 * @since 6.0.0
 * @return array
 */
function wpussc_get_cart_summary()
{
    $lines = array();
    foreach (wpussc_get_cart() as $item) {
        $name = str_replace(')(', ' - ', wpussc_get_the_name($item['name']));
        $lines[] = (int) $item['quantity'] . ' x ' . $name;
    }
    return $lines;
}

/**
 * Builds the customer details form.
 *
 * @since 6.0.0
 * @param string $return_url Page shown after the form is sent, usually the page holding the PayPal cart.
 * @return string Form HTML, "" when no return URL is set.
 */
function wpussc_render_checkout_form($return_url)
{
    $return_url = esc_url_raw((string) $return_url);
    if ($return_url === '') {
        if (current_user_can('edit_posts')) {
            return '<p class="wpussc-cart-error">' . esc_html__('Please set the return URL of this form.', 'wp-ultra-simple-paypal-shopping-cart') . '</p>';
        }
        return '';
    }

    static $instance = 0;
    $instance++;
    $id = 'wpussc-form-' . $instance . '-';

    $field = function ($name, $label, $type = 'text', $required = true, $autocomplete = '') use ($id) {
        return '<div class="name-component">'
            . '<label for="' . esc_attr($id . $name) . '">' . esc_html($label) . ':</label>'
            . '<input type="' . esc_attr($type) . '" id="' . esc_attr($id . $name) . '" name="' . esc_attr($name) . '"'
            . ($autocomplete !== '' ? ' autocomplete="' . esc_attr($autocomplete) . '"' : '')
            . ' maxlength="200"' . ($required ? ' required' : '') . '>'
            . '</div>';
    };

    $html = '<form class="wpussc-checkout-form" action="' . esc_url(admin_url('admin-post.php')) . '" method="post">';
    $html .= '<input type="hidden" name="action" value="wpussc_checkout_form">';
    $html .= '<input type="hidden" name="returnUrl" value="' . esc_url($return_url) . '">';
    $html .= wp_nonce_field('wpussc_checkout_form', 'wpussc_form_nonce', false, false);
    // Honeypot: hidden from people, filled by most spam robots.
    $html .= '<div class="wpussc-hp" aria-hidden="true"><label>Website<input type="text" name="wpussc_website" value="" tabindex="-1" autocomplete="off"></label></div>';

    $html .= '<div class="form-container">';
    $html .= '<div class="two-entry-container">'
        . $field('given-name', __('First Name', 'wp-ultra-simple-paypal-shopping-cart'), 'text', true, 'given-name')
        . $field('family-name', __('Last Name', 'wp-ultra-simple-paypal-shopping-cart'), 'text', true, 'family-name')
        . '</div>';

    $contact = '';
    if (get_option('wpus_form_include_email')) {
        $contact .= $field('email', __('Email', 'wp-ultra-simple-paypal-shopping-cart'), 'email', true, 'email');
    }
    if (get_option('wpus_form_include_phone')) {
        $contact .= $field('tel', __('Phone Number', 'wp-ultra-simple-paypal-shopping-cart'), 'tel', true, 'tel');
    }
    if ($contact !== '') {
        $html .= '<div class="two-entry-container">' . $contact . '</div>';
    }

    if (get_option('wpus_form_include_address')) {
        $html .= '<fieldset class="address-components-container"><legend>' . esc_html__('Address', 'wp-ultra-simple-paypal-shopping-cart') . '</legend>'
            . $field('street-address', __('Street', 'wp-ultra-simple-paypal-shopping-cart'), 'text', true, 'address-line1')
            . $field('complement', __('Complement', 'wp-ultra-simple-paypal-shopping-cart'), 'text', false, 'address-line2')
            . $field('address-level2', __('City', 'wp-ultra-simple-paypal-shopping-cart'), 'text', true, 'address-level2')
            . $field('postal-code', __('Zip Code', 'wp-ultra-simple-paypal-shopping-cart'), 'text', true, 'postal-code')
            . $field('country', __('Country', 'wp-ultra-simple-paypal-shopping-cart'), 'text', true, 'country-name')
            . '</fieldset>';
    }

    if (get_option('wpus_form_include_message')) {
        $html .= '<div class="message-container">'
            . '<label for="' . esc_attr($id . 'message') . '">' . esc_html__('Message', 'wp-ultra-simple-paypal-shopping-cart') . ':</label>'
            . '<textarea id="' . esc_attr($id . 'message') . '" name="message" maxlength="2000"></textarea>'
            . '</div>';
    }

    if (get_option('wpussc_form_require_consent')) {
        $html .= '<div class="wpussc-consent"><label for="' . esc_attr($id . 'consent') . '">'
            . '<input type="checkbox" id="' . esc_attr($id . 'consent') . '" name="wpussc_consent" value="1" required> '
            . esc_html(wpussc_get_consent_text()) . '</label></div>';
    }

    $html .= '<input type="submit" class="wpussc-form-submit" value="' . esc_attr__('Submit', 'wp-ultra-simple-paypal-shopping-cart') . '">';
    $html .= '</div></form>';

    return $html;
}

/**
 * Shortcode [wpussc_checkout_form return_url="https://example.com/cart/"].
 *
 * @since 6.0.0
 * @param array $atts Shortcode attributes.
 * @return string
 */
function wpussc_checkout_form_shortcode($atts)
{
    $atts = shortcode_atts(array('return_url' => ''), $atts, 'wpussc_checkout_form');
    return wpussc_render_checkout_form($atts['return_url']);
}
add_shortcode('wpussc_checkout_form', 'wpussc_checkout_form_shortcode');

/**
 * Stores the submitted form, notifies the shop owner and sends the customer
 * to the next step.
 *
 * @since 6.0.0
 * @return void
 */
function wpussc_process_checkout_form()
{
    $nonce = isset($_POST['wpussc_form_nonce']) ? sanitize_text_field(wp_unslash($_POST['wpussc_form_nonce'])) : '';
    if (!wp_verify_nonce($nonce, 'wpussc_checkout_form')) {
        wp_die(
            esc_html__('Your session has expired, please go back, reload the page and try again.', 'wp-ultra-simple-paypal-shopping-cart'),
            '',
            array('response' => 403, 'back_link' => true)
        );
    }

    // Only pages of this site are accepted as destination.
    $return_url = isset($_POST['returnUrl']) ? esc_url_raw(wp_unslash($_POST['returnUrl'])) : '';
    $return_url = wp_validate_redirect($return_url, home_url('/'));

    $read = function ($key, $max = 200) {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified above.
        $value = isset($_POST[$key]) && is_scalar($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
        return function_exists('mb_substr') ? mb_substr($value, 0, $max) : substr($value, 0, $max);
    };

    // A filled honeypot means a robot: act as if everything went fine.
    if ($read('wpussc_website') === '') {
        global $wpdb;

        if (get_option('wpussc_form_require_consent') && $read('wpussc_consent') !== '1') {
            wp_die(
                esc_html__('Please tick the consent box to send the form.', 'wp-ultra-simple-paypal-shopping-cart'),
                '',
                array('response' => 400, 'back_link' => true)
            );
        }

        $message = isset($_POST['message']) && is_scalar($_POST['message'])
            ? sanitize_textarea_field(wp_unslash($_POST['message']))
            : '';

        $data = array(
            'firstName'  => $read('given-name'),
            'LastName'   => $read('family-name'),
            'email'      => sanitize_email($read('email')),
            'phone'      => $read('tel', 50),
            'msg'        => function_exists('mb_substr') ? mb_substr($message, 0, 2000) : substr($message, 0, 2000),
            'street'     => $read('street-address'),
            'complement' => $read('complement'),
            'city'       => $read('address-level2'),
            'zip'        => $read('postal-code', 30),
            'country'    => $read('country', 100),
            'cart'       => implode('; ', wpussc_get_cart_summary()),
        );

        if ($data['firstName'] !== '' && $data['LastName'] !== '') {
            // "E-mail only" mode keeps nothing on this site.
            if (get_option('wpussc_form_storage') !== 'email') {
                wpussc_maybe_create_form_table();
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- insert into the plugin's own table.
                $wpdb->insert($wpdb->prefix . 'wpussc_form_submited', $data);
            }

            $recipient = sanitize_email(get_option('form_submission_email'));
            if ($recipient !== '') {
                $labels = array(
                    'firstName'  => __('First Name', 'wp-ultra-simple-paypal-shopping-cart'),
                    'LastName'   => __('Last Name', 'wp-ultra-simple-paypal-shopping-cart'),
                    'email'      => __('Email', 'wp-ultra-simple-paypal-shopping-cart'),
                    'phone'      => __('Phone Number', 'wp-ultra-simple-paypal-shopping-cart'),
                    'msg'        => __('Message', 'wp-ultra-simple-paypal-shopping-cart'),
                    'street'     => __('Street', 'wp-ultra-simple-paypal-shopping-cart'),
                    'complement' => __('Complement', 'wp-ultra-simple-paypal-shopping-cart'),
                    'city'       => __('City', 'wp-ultra-simple-paypal-shopping-cart'),
                    'zip'        => __('Zip Code', 'wp-ultra-simple-paypal-shopping-cart'),
                    'country'    => __('Country', 'wp-ultra-simple-paypal-shopping-cart'),
                    'cart'       => __('Shopping Cart', 'wp-ultra-simple-paypal-shopping-cart'),
                );
                $body = __('A new form submission has been made.', 'wp-ultra-simple-paypal-shopping-cart') . "\n";
                foreach ($data as $key => $value) {
                    if ($value !== '') {
                        $body .= "\n" . $labels[$key] . ': ' . $value;
                    }
                }
                // No custom headers: nothing typed by the visitor can reach the mail headers.
                wp_mail(
                    $recipient,
                    sprintf(
                        /* translators: %s: site name. */
                        __('[%s] New form submission', 'wp-ultra-simple-paypal-shopping-cart'),
                        wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES)
                    ),
                    $body
                );
            }
        }
    }

    wp_safe_redirect($return_url);
    exit;
}
add_action('admin_post_wpussc_checkout_form', 'wpussc_process_checkout_form');
add_action('admin_post_nopriv_wpussc_checkout_form', 'wpussc_process_checkout_form');

/**
 * Returns the rows of the settings table dedicated to the form.
 *
 * @since 6.0.0
 * @return string
 */
function wpussc_form_settings_rows()
{
    $checkboxes = array(
        'wpus_form_include_email'   => __('Include email field in the form', 'wp-ultra-simple-paypal-shopping-cart'),
        'wpus_form_include_phone'   => __('Include phone field in the form', 'wp-ultra-simple-paypal-shopping-cart'),
        'wpus_form_include_address' => __('Include address fields in the form', 'wp-ultra-simple-paypal-shopping-cart'),
        'wpus_form_include_message' => __('Include message field in the form', 'wp-ultra-simple-paypal-shopping-cart'),
    );

    $html = '<tr valign="top"><th scope="row">' . esc_html__('Built-in customer form', 'wp-ultra-simple-paypal-shopping-cart') . '</th><td>';
    $html .= '<p>' . esc_html__('The "Simple form" block, the Elementor widget and the [wpussc_checkout_form return_url="..."] shortcode display a customer details form you can use as step 2.', 'wp-ultra-simple-paypal-shopping-cart') . '</p>';
    foreach ($checkboxes as $option => $label) {
        $html .= '<label><input type="checkbox" name="' . esc_attr($option) . '" value="1" ' . checked((bool) get_option($option), true, false) . '> '
            . esc_html($label) . '</label><br>';
    }
    $html .= '</td></tr>';

    $html .= '<tr valign="top"><th scope="row">' . esc_html__('Send an email to this address upon form submission.', 'wp-ultra-simple-paypal-shopping-cart') . '</th><td>'
        . '<input type="email" name="form_submission_email" value="' . esc_attr(get_option('form_submission_email')) . '" size="100"><br>'
        . esc_html__('If you provide an email address, the form will be sent to this address upon submission.', 'wp-ultra-simple-paypal-shopping-cart')
        . '</td></tr>';

    return $html . wpussc_privacy_settings_rows();
}

/**
 * Saves the form settings. Called by the options page once its nonce and the
 * user capability have been checked.
 *
 * @since 6.0.0
 * @return void
 */
function wpussc_form_save_settings()
{
    // phpcs:disable WordPress.Security.NonceVerification.Missing -- verified by wpussc_show_options_page().
    foreach (array('wpus_form_include_email', 'wpus_form_include_phone', 'wpus_form_include_address', 'wpus_form_include_message') as $option) {
        update_option($option, empty($_POST[$option]) ? '' : '1');
    }
    $email = isset($_POST['form_submission_email']) ? sanitize_email(wp_unslash($_POST['form_submission_email'])) : '';
    // phpcs:enable WordPress.Security.NonceVerification.Missing
    update_option('form_submission_email', $email);
    wpussc_privacy_save_settings();
}
