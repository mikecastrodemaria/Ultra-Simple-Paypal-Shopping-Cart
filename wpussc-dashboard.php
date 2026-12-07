<?php
/**
 * "Activity" tab of the settings page: getting started checklist, payment
 * journal, contacts collected by the built-in form and privacy tools.
 *
 * Payment and card details stay at PayPal. The journal only keeps what is
 * needed to find a payment there (date, amount, status, transaction ID), and
 * the contacts are the ones customers typed in the optional form, with their
 * consent, for as long as the shop owner decides.
 *
 * @package WP_Ultra_Simple_PayPal_Shopping_Cart
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

// Default settings.
add_option('wpussc_form_require_consent', '1');
add_option('wpussc_form_consent_text', '');
add_option('wpussc_form_storage', 'database');
add_option('wpussc_form_retention_days', '0');
add_option('wpussc_reassurance_enabled', '');
add_option('wpussc_reassurance_text', '');
add_option('wpussc_support_author', '');

/** Number of payments kept in the journal. */
define('WPUSSC_PAYMENT_LOG_SIZE', 200);

/**
 * URL of the settings page, on the "Activity" tab.
 *
 * @since 6.1.0
 * @param array $args Query arguments to add.
 * @return string
 */
function wpussc_activity_url($args = array())
{
    $url = admin_url('options-general.php?page=' . rawurlencode(plugin_basename(WUSPSC_PLUGIN_DIR . 'wpussc-option.php')));
    return add_query_arg($args, $url) . '#tabs-7';
}

/**
 * Consent sentence shown next to the checkbox of the customer form.
 *
 * @since 6.1.0
 * @return string
 */
function wpussc_get_consent_text()
{
    $text = trim((string) get_option('wpussc_form_consent_text'));
    if ($text === '') {
        $text = __('I agree that this site keeps the details I enter here so the shop can contact me about my order.', 'wp-ultra-simple-paypal-shopping-cart');
    }
    return $text;
}

/**
 * Reassurance sentence shown under the PayPal button.
 *
 * @since 6.1.0
 * @return string
 */
function wpussc_get_reassurance_text()
{
    $text = trim((string) get_option('wpussc_reassurance_text'));
    if ($text === '') {
        $text = __('Secure payment by PayPal. Your card and bank details never reach this site.', 'wp-ultra-simple-paypal-shopping-cart');
    }
    return $text;
}

/**
 * HTML of the reassurance notice, "" when it is disabled.
 *
 * @since 6.1.0
 * @return string
 */
function wpussc_reassurance_html()
{
    if (!get_option('wpussc_reassurance_enabled')) {
        return '';
    }
    return '<p class="wpussc-reassurance">' . esc_html(wpussc_get_reassurance_text()) . '</p>';
}

/*
 * Payment journal.
 */

/**
 * Adds a payment to the journal. No customer detail is kept.
 *
 * @since 6.1.0
 * @param array $entry txn_id, amount, currency, status (PayPal payment status),
 *                     result (verified, mismatch or other) and note.
 * @return void
 */
function wpussc_log_payment($entry)
{
    $entry = array(
        'time'     => time(),
        'txn_id'   => isset($entry['txn_id']) ? substr(preg_replace('/[^A-Za-z0-9]/', '', (string) $entry['txn_id']), 0, 40) : '',
        'amount'   => isset($entry['amount']) ? (float) $entry['amount'] : 0.0,
        'currency' => isset($entry['currency']) ? substr(preg_replace('/[^A-Za-z]/', '', (string) $entry['currency']), 0, 3) : '',
        'status'   => isset($entry['status']) ? substr(sanitize_text_field((string) $entry['status']), 0, 40) : '',
        'result'   => isset($entry['result']) && in_array($entry['result'], array('verified', 'mismatch', 'other'), true) ? $entry['result'] : 'other',
        'note'     => isset($entry['note']) ? substr(sanitize_text_field((string) $entry['note']), 0, 300) : '',
        'sandbox'  => get_option('is_sandbox') == '1',
    );

    $log = get_option('wpussc_payment_log');
    if (!is_array($log)) {
        $log = array();
    }

    // PayPal may repeat a notification: one line per transaction and status.
    foreach ($log as $line) {
        if ($line['txn_id'] === $entry['txn_id'] && $line['status'] === $entry['status'] && $line['result'] === $entry['result']) {
            return;
        }
    }

    array_unshift($log, $entry);
    update_option('wpussc_payment_log', array_slice($log, 0, WPUSSC_PAYMENT_LOG_SIZE), false);
}

/**
 * Returns the payment journal, most recent first.
 *
 * @since 6.1.0
 * @return array
 */
function wpussc_get_payment_log()
{
    $log = get_option('wpussc_payment_log');
    return is_array($log) ? $log : array();
}

/*
 * Contacts collected by the built-in form.
 */

/**
 * Name of the table storing the submitted forms.
 *
 * @since 6.1.0
 * @return string
 */
function wpussc_contacts_table()
{
    global $wpdb;
    return $wpdb->prefix . 'wpussc_form_submited';
}

/**
 * Tells whether the contacts table exists.
 *
 * @since 6.1.0
 * @return bool
 */
function wpussc_contacts_table_exists()
{
    global $wpdb;
    $table = wpussc_contacts_table();
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- existence check of the plugin's own table.
    return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) === $table;
}

/**
 * Deletes the contacts older than the retention period.
 *
 * @since 6.1.0
 * @return void
 */
function wpussc_purge_old_contacts()
{
    global $wpdb;

    $days = (int) get_option('wpussc_form_retention_days');
    if ($days < 1 || !wpussc_contacts_table_exists()) {
        return;
    }
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- plugin's own table.
    $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE date_created < DATE_SUB(NOW(), INTERVAL %d DAY)', wpussc_contacts_table(), $days));
}
add_action('wpussc_daily_cleanup', 'wpussc_purge_old_contacts');

/**
 * Schedules the daily cleanup.
 *
 * @since 6.1.0
 * @return void
 */
function wpussc_schedule_cleanup()
{
    if (!wp_next_scheduled('wpussc_daily_cleanup')) {
        wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', 'wpussc_daily_cleanup');
    }
}
add_action('admin_init', 'wpussc_schedule_cleanup');

/**
 * Stops the daily cleanup when the plugin is deactivated.
 *
 * @since 6.1.0
 * @return void
 */
function wpussc_unschedule_cleanup()
{
    wp_clear_scheduled_hook('wpussc_daily_cleanup');
}

/**
 * Stops anyone who may not manage the shop. Each "Activity" tab action then
 * verifies its own nonce.
 *
 * @since 6.1.0
 * @return void
 */
function wpussc_check_activity_capability()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You are not allowed to do this.', 'wp-ultra-simple-paypal-shopping-cart'), '', array('response' => 403));
    }
}

/**
 * Deletes one contact.
 *
 * @since 6.1.0
 * @return void
 */
function wpussc_handle_delete_contact()
{
    global $wpdb;

    wpussc_check_activity_capability();
    check_admin_referer('wpussc_delete_contact');
    $id = isset($_POST['contact_id']) ? absint($_POST['contact_id']) : 0;
    if ($id > 0 && wpussc_contacts_table_exists()) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- plugin's own table.
        $wpdb->delete(wpussc_contacts_table(), array('id' => $id), array('%d'));
    }
    wp_safe_redirect(wpussc_activity_url(array('wpussc_notice' => 'contact_deleted')));
    exit;
}
add_action('admin_post_wpussc_delete_contact', 'wpussc_handle_delete_contact');

/**
 * Deletes every contact.
 *
 * @since 6.1.0
 * @return void
 */
function wpussc_handle_delete_all_contacts()
{
    global $wpdb;

    wpussc_check_activity_capability();
    check_admin_referer('wpussc_delete_all_contacts');
    $notice = 'confirm_needed';
    if (!empty($_POST['wpussc_confirm']) && wpussc_contacts_table_exists()) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- plugin's own table.
        $wpdb->query($wpdb->prepare('DELETE FROM %i', wpussc_contacts_table()));
        $notice = 'contacts_deleted';
    }
    wp_safe_redirect(wpussc_activity_url(array('wpussc_notice' => $notice)));
    exit;
}
add_action('admin_post_wpussc_delete_all_contacts', 'wpussc_handle_delete_all_contacts');

/**
 * Formats one CSV cell. A leading quote neutralises spreadsheet formulas.
 *
 * @since 6.1.0
 * @param string $value Cell value.
 * @return string
 */
function wpussc_csv_cell($value)
{
    $value = (string) $value;
    if ($value !== '' && strpos('=+-@', $value[0]) !== false) {
        $value = "'" . $value;
    }
    return '"' . str_replace('"', '""', $value) . '"';
}

/**
 * Sends every contact as a CSV file.
 *
 * @since 6.1.0
 * @return void
 */
function wpussc_handle_export_contacts()
{
    global $wpdb;

    wpussc_check_activity_capability();
    check_admin_referer('wpussc_export_contacts');

    $columns = array('date_created', 'firstName', 'LastName', 'email', 'phone', 'street', 'complement', 'city', 'zip', 'country', 'msg', 'cart');
    $rows = array();
    if (wpussc_contacts_table_exists()) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- plugin's own table.
        $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i ORDER BY id DESC', wpussc_contacts_table()), ARRAY_A);
    }

    $csv = implode(',', array_map('wpussc_csv_cell', $columns)) . "\r\n";
    foreach ((array) $rows as $row) {
        $cells = array();
        foreach ($columns as $column) {
            $cells[] = wpussc_csv_cell(isset($row[$column]) ? $row[$column] : '');
        }
        $csv .= implode(',', $cells) . "\r\n";
    }

    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="contacts-' . gmdate('Y-m-d') . '.csv"');
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, cells are quoted by wpussc_csv_cell(), this is not HTML.
    echo "\xEF\xBB\xBF" . $csv;
    exit;
}
add_action('admin_post_wpussc_export_contacts', 'wpussc_handle_export_contacts');

/**
 * Empties the payment journal.
 *
 * @since 6.1.0
 * @return void
 */
function wpussc_handle_clear_payment_log()
{
    wpussc_check_activity_capability();
    check_admin_referer('wpussc_clear_payment_log');
    delete_option('wpussc_payment_log');
    wp_safe_redirect(wpussc_activity_url(array('wpussc_notice' => 'journal_cleared')));
    exit;
}
add_action('admin_post_wpussc_clear_payment_log', 'wpussc_handle_clear_payment_log');

/**
 * Checks that this site can reach PayPal, the way the payment check does.
 *
 * @since 6.1.0
 * @return void
 */
function wpussc_handle_test_paypal()
{
    wpussc_check_activity_capability();
    check_admin_referer('wpussc_test_paypal');

    $sandbox = get_option('is_sandbox') == '1';
    $response = wp_remote_post(
        $sandbox ? 'https://ipnpb.sandbox.paypal.com/cgi-bin/webscr' : 'https://ipnpb.paypal.com/cgi-bin/webscr',
        array(
            'timeout'    => 15,
            'user-agent' => 'WPUSSC/' . WUSPSC_VERSION,
            'body'       => array('cmd' => '_notify-validate'),
        )
    );

    $result = array('time' => time(), 'ok' => false, 'sandbox' => $sandbox, 'message' => '');
    if (is_wp_error($response)) {
        $result['message'] = $response->get_error_message();
    } elseif (in_array(trim(wp_remote_retrieve_body($response)), array('INVALID', 'VERIFIED'), true)) {
        // PayPal answers "INVALID" to this empty test message: the line works.
        $result['ok'] = true;
    } else {
        /* translators: %d: HTTP status code. */
        $result['message'] = sprintf(__('Unexpected answer from PayPal (HTTP %d).', 'wp-ultra-simple-paypal-shopping-cart'), (int) wp_remote_retrieve_response_code($response));
    }
    update_option('wpussc_last_connection_test', $result, false);

    wp_safe_redirect(wpussc_activity_url());
    exit;
}
add_action('admin_post_wpussc_test_paypal', 'wpussc_handle_test_paypal');

/*
 * Settings.
 */

/**
 * Rows of the settings table about privacy: consent, storage, retention and
 * the reassurance notice.
 *
 * @since 6.1.0
 * @return string
 */
function wpussc_privacy_settings_rows()
{
    $storage = get_option('wpussc_form_storage') === 'email' ? 'email' : 'database';

    $html = '<tr valign="top"><th scope="row">' . esc_html__('Customer form: consent', 'wp-ultra-simple-paypal-shopping-cart') . '</th><td>'
        . '<label><input type="checkbox" name="wpussc_form_require_consent" value="1" ' . checked((bool) get_option('wpussc_form_require_consent'), true, false) . '> '
        . esc_html__('Ask customers to tick a consent box before sending the form (recommended)', 'wp-ultra-simple-paypal-shopping-cart') . '</label><br>'
        . '<input type="text" name="wpussc_form_consent_text" value="' . esc_attr(get_option('wpussc_form_consent_text')) . '" size="100" maxlength="300" placeholder="' . esc_attr(wpussc_get_consent_text()) . '"><br>'
        . esc_html__('Sentence shown next to the box. Leave empty to use the default sentence.', 'wp-ultra-simple-paypal-shopping-cart')
        . '</td></tr>';

    $html .= '<tr valign="top"><th scope="row">' . esc_html__('Customer form: what happens to the details', 'wp-ultra-simple-paypal-shopping-cart') . '</th><td>'
        . '<label><input type="radio" name="wpussc_form_storage" value="database" ' . checked($storage, 'database', false) . '> '
        . esc_html__('Keep them on this site, in the contact list of the "Activity" tab', 'wp-ultra-simple-paypal-shopping-cart') . '</label><br>'
        . '<label><input type="radio" name="wpussc_form_storage" value="email" ' . checked($storage, 'email', false) . '> '
        . esc_html__('Keep nothing on this site, only send them to the e-mail address above', 'wp-ultra-simple-paypal-shopping-cart') . '</label><br><br>'
        . '<label>' . esc_html__('Delete the contacts automatically after', 'wp-ultra-simple-paypal-shopping-cart')
        . ' <input type="number" name="wpussc_form_retention_days" value="' . esc_attr((int) get_option('wpussc_form_retention_days')) . '" min="0" max="3650" step="1" size="5"> '
        . esc_html__('days (0 = keep them until you delete them)', 'wp-ultra-simple-paypal-shopping-cart') . '</label>'
        . '</td></tr>';

    $html .= '<tr valign="top"><th scope="row">' . esc_html__('Reassurance notice', 'wp-ultra-simple-paypal-shopping-cart') . '</th><td>'
        . '<label><input type="checkbox" name="wpussc_reassurance_enabled" value="1" ' . checked((bool) get_option('wpussc_reassurance_enabled'), true, false) . '> '
        . esc_html__('Show a short notice under the PayPal button', 'wp-ultra-simple-paypal-shopping-cart') . '</label><br>'
        . '<input type="text" name="wpussc_reassurance_text" value="' . esc_attr(get_option('wpussc_reassurance_text')) . '" size="100" maxlength="300" placeholder="' . esc_attr(wpussc_get_reassurance_text()) . '"><br>'
        . esc_html__('Leave empty to use the default sentence.', 'wp-ultra-simple-paypal-shopping-cart')
        . '</td></tr>';

    $html .= '<tr valign="top"><th scope="row">' . esc_html__('Support the author', 'wp-ultra-simple-paypal-shopping-cart') . '</th><td>'
        . '<label><input type="checkbox" name="wpussc_support_author" value="1" ' . checked((bool) get_option('wpussc_support_author'), true, false) . '> '
        . esc_html__("Add the plugin author's PayPal partner codes to the orders sent to PayPal", 'wp-ultra-simple-paypal-shopping-cart') . '</label><br>'
        . esc_html__('Optional and off by default. PayPal may pay the author a commission. Nothing changes for you or your customers: same prices, same fees, no extra data.', 'wp-ultra-simple-paypal-shopping-cart')
        . '</td></tr>';

    return $html;
}

/**
 * Hidden fields that credit the plugin author on PayPal.
 *
 * Empty unless the site owner ticked "Support the author" in the settings.
 *
 * @since 6.1.2
 * @return string HTML, "" when the option is off.
 */
function wpussc_partner_fields()
{
    if (!get_option('wpussc_support_author')) {
        return '';
    }
    return '<input type="hidden" name="mrb" value="DKBDRZGU62JYC"><input type="hidden" name="bn" value="UltraProdSAS_SI_ADHOC">';
}

/**
 * Saves the privacy settings. Called by the options page once its nonce and
 * the user capability have been checked.
 *
 * @since 6.1.0
 * @return void
 */
function wpussc_privacy_save_settings()
{
    // phpcs:disable WordPress.Security.NonceVerification.Missing -- verified by wpussc_show_options_page().
    update_option('wpussc_form_require_consent', empty($_POST['wpussc_form_require_consent']) ? '' : '1');
    update_option('wpussc_reassurance_enabled', empty($_POST['wpussc_reassurance_enabled']) ? '' : '1');
    update_option('wpussc_support_author', empty($_POST['wpussc_support_author']) ? '' : '1');
    update_option('wpussc_form_consent_text', isset($_POST['wpussc_form_consent_text']) ? sanitize_text_field(wp_unslash($_POST['wpussc_form_consent_text'])) : '');
    update_option('wpussc_reassurance_text', isset($_POST['wpussc_reassurance_text']) ? sanitize_text_field(wp_unslash($_POST['wpussc_reassurance_text'])) : '');
    update_option('wpussc_form_storage', isset($_POST['wpussc_form_storage']) && $_POST['wpussc_form_storage'] === 'email' ? 'email' : 'database');
    update_option('wpussc_form_retention_days', (string) min(3650, isset($_POST['wpussc_form_retention_days']) ? absint($_POST['wpussc_form_retention_days']) : 0));
    // phpcs:enable WordPress.Security.NonceVerification.Missing
}

/*
 * "Activity" tab.
 */

/**
 * Builds the getting started checklist.
 *
 * @since 6.1.0
 * @return array List of array(state, title, help), state being ok, todo or info.
 */
function wpussc_get_checklist()
{
    $items = array();
    $sandbox = get_option('is_sandbox') == '1';

    $email = (string) get_option('cart_paypal_email');
    $items[] = is_email($email)
        ? array('ok', __('PayPal e-mail address', 'wp-ultra-simple-paypal-shopping-cart'), $email)
        : array('todo', __('PayPal e-mail address', 'wp-ultra-simple-paypal-shopping-cart'), __('Enter the e-mail address of your PayPal account in the "Settings" tab: payments are sent to it.', 'wp-ultra-simple-paypal-shopping-cart'));

    $currency = (string) get_option('cart_payment_currency');
    $items[] = $currency !== ''
        ? array('ok', __('Currency', 'wp-ultra-simple-paypal-shopping-cart'), $currency)
        : array('todo', __('Currency', 'wp-ultra-simple-paypal-shopping-cart'), __('Choose the currency of your shop in the "Settings" tab.', 'wp-ultra-simple-paypal-shopping-cart'));

    $test = get_option('wpussc_last_connection_test');
    if (!is_array($test)) {
        $items[] = array('todo', __('Connection to PayPal', 'wp-ultra-simple-paypal-shopping-cart'), __('Not tested yet. Use the button below.', 'wp-ultra-simple-paypal-shopping-cart'));
    } elseif (!empty($test['ok'])) {
        /* translators: %s: date and time of the test. */
        $items[] = array('ok', __('Connection to PayPal', 'wp-ultra-simple-paypal-shopping-cart'), sprintf(__('Working, tested on %s.', 'wp-ultra-simple-paypal-shopping-cart'), wp_date(get_option('date_format') . ' ' . get_option('time_format'), (int) $test['time'])));
    } else {
        /* translators: %s: error message. */
        $items[] = array('todo', __('Connection to PayPal', 'wp-ultra-simple-paypal-shopping-cart'), sprintf(__('The last test failed: %s Your host may block outgoing connections, ask its support.', 'wp-ultra-simple-paypal-shopping-cart'), (string) $test['message']));
    }

    $log = wpussc_get_payment_log();
    $items[] = !empty($log)
        ? array('ok', __('Payment confirmed by PayPal', 'wp-ultra-simple-paypal-shopping-cart'), __('This site already received a payment confirmation from PayPal.', 'wp-ultra-simple-paypal-shopping-cart'))
        : array('todo', __('Payment confirmed by PayPal', 'wp-ultra-simple-paypal-shopping-cart'), __('No confirmation received yet. Make a test purchase: it appears in the journal below a few seconds after the payment.', 'wp-ultra-simple-paypal-shopping-cart'));

    $items[] = $sandbox
        ? array('info', __('Test mode is on', 'wp-ultra-simple-paypal-shopping-cart'), __('Payments go to the PayPal sandbox: no real money moves. Switch to "Production" in the "Settings" tab when you are ready to sell.', 'wp-ultra-simple-paypal-shopping-cart'))
        : array('ok', __('Live mode', 'wp-ultra-simple-paypal-shopping-cart'), __('Real payments are accepted.', 'wp-ultra-simple-paypal-shopping-cart'));

    if (get_option('wpussc_form_storage') === 'email') {
        $items[] = sanitize_email(get_option('form_submission_email')) !== ''
            ? array('ok', __('Customer details', 'wp-ultra-simple-paypal-shopping-cart'), __('Nothing is kept on this site, the form is only sent to you by e-mail.', 'wp-ultra-simple-paypal-shopping-cart'))
            : array('todo', __('Customer details', 'wp-ultra-simple-paypal-shopping-cart'), __('The customer form keeps nothing on this site, but no e-mail address is set to receive it: enter one in the "Settings" tab.', 'wp-ultra-simple-paypal-shopping-cart'));
    } elseif ((int) get_option('wpussc_form_retention_days') > 0) {
        /* translators: %d: number of days. */
        $items[] = array('ok', __('Customer details', 'wp-ultra-simple-paypal-shopping-cart'), sprintf(__('Contacts are deleted automatically after %d days.', 'wp-ultra-simple-paypal-shopping-cart'), (int) get_option('wpussc_form_retention_days')));
    } else {
        $items[] = array('info', __('Customer details', 'wp-ultra-simple-paypal-shopping-cart'), __('Contacts sent with the customer form are kept until you delete them. You can set an automatic deletion delay in the "Settings" tab.', 'wp-ultra-simple-paypal-shopping-cart'));
    }

    return $items;
}

/**
 * Last lines of the PayPal debug log.
 *
 * @since 6.1.0
 * @return string "" when there is no log.
 */
function wpussc_get_debug_log_tail()
{
    global $wp_filesystem;

    if (!function_exists('WP_Filesystem')) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }
    $file = WPUSSC_PayPal_IPN::log_file();
    if (!WP_Filesystem() || !is_object($wp_filesystem) || $wp_filesystem->method !== 'direct' || !$wp_filesystem->exists($file)) {
        return '';
    }
    $lines = preg_split('/\r?\n/', trim((string) $wp_filesystem->get_contents($file)));
    return implode("\n", array_slice($lines, -40));
}

/**
 * Displays the "Activity" tab.
 *
 * @since 6.1.0
 * @return void
 */
function wpussc_render_activity_tab()
{
    global $wpdb;

    $date_format = get_option('date_format') . ' ' . get_option('time_format');
    $action_url = admin_url('admin-post.php');

    $notices = array(
        'contact_deleted'  => __('Contact deleted.', 'wp-ultra-simple-paypal-shopping-cart'),
        'contacts_deleted' => __('All contacts deleted.', 'wp-ultra-simple-paypal-shopping-cart'),
        'confirm_needed'   => __('Nothing was deleted: tick the confirmation box first.', 'wp-ultra-simple-paypal-shopping-cart'),
        'journal_cleared'  => __('Payment journal emptied.', 'wp-ultra-simple-paypal-shopping-cart'),
    );
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display of a fixed message chosen from the list above.
    $notice = isset($_GET['wpussc_notice']) ? sanitize_key(wp_unslash($_GET['wpussc_notice'])) : '';
    ?>
    <div id="tabs-7" class="wpussc-activity">
        <?php if (isset($notices[$notice])) : ?>
            <div class="notice notice-info inline"><p><?php echo esc_html($notices[$notice]); ?></p></div>
        <?php endif; ?>

        <p>
            <a class="button button-primary button-hero" href="<?php echo esc_url(wpussc_wizard_url()); ?>"><?php esc_html_e('Add a product', 'wp-ultra-simple-paypal-shopping-cart'); ?></a><br>
            <?php esc_html_e('A few questions, and your product page is created with its "Add to cart" button.', 'wp-ultra-simple-paypal-shopping-cart'); ?>
        </p>

        <h2><?php esc_html_e('Getting started', 'wp-ultra-simple-paypal-shopping-cart'); ?></h2>
        <ul class="wpussc-checklist">
            <?php foreach (wpussc_get_checklist() as $item) : ?>
                <li class="wpussc-check-<?php echo esc_attr($item[0]); ?>">
                    <span class="dashicons <?php echo esc_attr($item[0] === 'ok' ? 'dashicons-yes-alt' : ($item[0] === 'todo' ? 'dashicons-warning' : 'dashicons-info')); ?>" aria-hidden="true"></span>
                    <strong><?php echo esc_html($item[1]); ?></strong><br>
                    <?php echo esc_html($item[2]); ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <form method="post" action="<?php echo esc_url($action_url); ?>">
            <input type="hidden" name="action" value="wpussc_test_paypal">
            <?php wp_nonce_field('wpussc_test_paypal'); ?>
            <input type="submit" class="button button-primary" value="<?php esc_attr_e('Test the connection to PayPal', 'wp-ultra-simple-paypal-shopping-cart'); ?>">
        </form>

        <h2><?php esc_html_e('Payment journal', 'wp-ultra-simple-paypal-shopping-cart'); ?></h2>
        <p><?php esc_html_e('Payments confirmed by PayPal. No customer name, address or card detail is kept here: open the payment in PayPal to see who paid and where to ship.', 'wp-ultra-simple-paypal-shopping-cart'); ?></p>
        <?php $log = wpussc_get_payment_log(); ?>
        <?php if (empty($log)) : ?>
            <p><em><?php esc_html_e('No payment yet.', 'wp-ultra-simple-paypal-shopping-cart'); ?></em></p>
        <?php else : ?>
            <table class="widefat striped">
                <thead><tr>
                    <th><?php esc_html_e('Date', 'wp-ultra-simple-paypal-shopping-cart'); ?></th>
                    <th><?php esc_html_e('Amount', 'wp-ultra-simple-paypal-shopping-cart'); ?></th>
                    <th><?php esc_html_e('PayPal status', 'wp-ultra-simple-paypal-shopping-cart'); ?></th>
                    <th><?php esc_html_e('Check by this site', 'wp-ultra-simple-paypal-shopping-cart'); ?></th>
                    <th><?php esc_html_e('Transaction', 'wp-ultra-simple-paypal-shopping-cart'); ?></th>
                </tr></thead>
                <tbody>
                <?php foreach (array_slice($log, 0, 50) as $line) : ?>
                    <tr>
                        <td><?php echo esc_html(wp_date($date_format, (int) $line['time'])); ?></td>
                        <td><?php echo esc_html(number_format_i18n((float) $line['amount'], 2) . ' ' . $line['currency']); ?></td>
                        <td>
                            <?php echo esc_html($line['status']); ?>
                            <?php if (!empty($line['sandbox'])) : ?>
                                <em>(<?php esc_html_e('test', 'wp-ultra-simple-paypal-shopping-cart'); ?>)</em>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            if ($line['result'] === 'verified') {
                                esc_html_e('Matches the order', 'wp-ultra-simple-paypal-shopping-cart');
                            } elseif ($line['result'] === 'mismatch') {
                                echo '<strong class="wpussc-mismatch">' . esc_html__('To check before shipping', 'wp-ultra-simple-paypal-shopping-cart') . '</strong><br>' . esc_html($line['note']);
                            } else {
                                echo '&mdash;';
                            }
                            ?>
                        </td>
                        <td>
                            <?php if ($line['txn_id'] !== '') : ?>
                                <code><?php echo esc_html($line['txn_id']); ?></code><br>
                                <a href="<?php echo esc_url('https://www.' . (!empty($line['sandbox']) ? 'sandbox.' : '') . 'paypal.com/activity/payment/' . rawurlencode($line['txn_id'])); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('View in PayPal', 'wp-ultra-simple-paypal-shopping-cart'); ?></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <form method="post" action="<?php echo esc_url($action_url); ?>" class="wpussc-inline-form">
                <input type="hidden" name="action" value="wpussc_clear_payment_log">
                <?php wp_nonce_field('wpussc_clear_payment_log'); ?>
                <input type="submit" class="button" value="<?php esc_attr_e('Empty the journal', 'wp-ultra-simple-paypal-shopping-cart'); ?>">
            </form>
        <?php endif; ?>

        <h2><?php esc_html_e('Contacts', 'wp-ultra-simple-paypal-shopping-cart'); ?></h2>
        <p><?php esc_html_e('Details customers typed in the optional customer form. They are yours to contact your customers; PayPal remains the reference for payments.', 'wp-ultra-simple-paypal-shopping-cart'); ?></p>
        <?php
        $contacts = array();
        $total = 0;
        if (wpussc_contacts_table_exists()) {
            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- plugin's own table, admin screen.
            $total = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i', wpussc_contacts_table()));
            $contacts = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i ORDER BY id DESC LIMIT 50', wpussc_contacts_table()), ARRAY_A);
            // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        }
        ?>
        <?php if ($total === 0) : ?>
            <p><em><?php esc_html_e('No contact yet.', 'wp-ultra-simple-paypal-shopping-cart'); ?></em></p>
        <?php else : ?>
            <p>
                <?php
                /* translators: 1: number of contacts shown, 2: total number of contacts. */
                echo esc_html(sprintf(__('Showing the %1$d most recent contacts out of %2$d. The export contains all of them.', 'wp-ultra-simple-paypal-shopping-cart'), count($contacts), $total));
                ?>
            </p>
            <table class="widefat striped">
                <thead><tr>
                    <th><?php esc_html_e('Date', 'wp-ultra-simple-paypal-shopping-cart'); ?></th>
                    <th><?php esc_html_e('Name', 'wp-ultra-simple-paypal-shopping-cart'); ?></th>
                    <th><?php esc_html_e('Email', 'wp-ultra-simple-paypal-shopping-cart'); ?></th>
                    <th><?php esc_html_e('Phone Number', 'wp-ultra-simple-paypal-shopping-cart'); ?></th>
                    <th><?php esc_html_e('Shopping Cart', 'wp-ultra-simple-paypal-shopping-cart'); ?></th>
                    <th></th>
                </tr></thead>
                <tbody>
                <?php foreach ($contacts as $contact) : ?>
                    <tr>
                        <td><?php echo esc_html(mysql2date($date_format, $contact['date_created'])); ?></td>
                        <td><?php echo esc_html(trim($contact['firstName'] . ' ' . $contact['LastName'])); ?></td>
                        <td><?php echo esc_html($contact['email']); ?></td>
                        <td><?php echo esc_html($contact['phone']); ?></td>
                        <td><?php echo esc_html($contact['cart']); ?></td>
                        <td>
                            <form method="post" action="<?php echo esc_url($action_url); ?>">
                                <input type="hidden" name="action" value="wpussc_delete_contact">
                                <input type="hidden" name="contact_id" value="<?php echo esc_attr((int) $contact['id']); ?>">
                                <?php wp_nonce_field('wpussc_delete_contact'); ?>
                                <input type="submit" class="button-link wpussc-delete" value="<?php esc_attr_e('Delete', 'wp-ultra-simple-paypal-shopping-cart'); ?>">
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <form method="post" action="<?php echo esc_url($action_url); ?>" class="wpussc-inline-form">
                <input type="hidden" name="action" value="wpussc_export_contacts">
                <?php wp_nonce_field('wpussc_export_contacts'); ?>
                <input type="submit" class="button" value="<?php esc_attr_e('Export all contacts (CSV)', 'wp-ultra-simple-paypal-shopping-cart'); ?>">
            </form>
            <form method="post" action="<?php echo esc_url($action_url); ?>" class="wpussc-inline-form">
                <input type="hidden" name="action" value="wpussc_delete_all_contacts">
                <?php wp_nonce_field('wpussc_delete_all_contacts'); ?>
                <label><input type="checkbox" name="wpussc_confirm" value="1"> <?php esc_html_e('I want to delete every contact, this cannot be undone', 'wp-ultra-simple-paypal-shopping-cart'); ?></label>
                <input type="submit" class="button" value="<?php esc_attr_e('Delete all contacts', 'wp-ultra-simple-paypal-shopping-cart'); ?>">
            </form>
        <?php endif; ?>

        <h2><?php esc_html_e('PayPal diagnostic log', 'wp-ultra-simple-paypal-shopping-cart'); ?></h2>
        <?php if (empty(get_option('wp_cart_enable_debug'))) : ?>
            <p><?php esc_html_e('The diagnostic log is off. If payments do not show up in the journal, turn "Debug" on in the "Settings" tab, make a test purchase and come back here.', 'wp-ultra-simple-paypal-shopping-cart'); ?></p>
        <?php else : ?>
            <?php $tail = wpussc_get_debug_log_tail(); ?>
            <?php if ($tail === '') : ?>
                <p><em><?php esc_html_e('The log is empty: PayPal has not contacted this site since the log was turned on.', 'wp-ultra-simple-paypal-shopping-cart'); ?></em></p>
            <?php else : ?>
                <pre class="wpussc-log"><?php echo esc_html($tail); ?></pre>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <?php
}

/*
 * WordPress privacy tools (Tools > Export / Erase personal data).
 */

/**
 * Suggests a paragraph for the privacy policy page of the site.
 *
 * @since 6.1.0
 * @return void
 */
function wpussc_add_privacy_policy_content()
{
    if (!function_exists('wp_add_privacy_policy_content')) {
        return;
    }
    $content = '<p>' . esc_html__('Payments on this site are handled by PayPal. When you pay, you leave this site for PayPal: your card and bank details are typed there and never reach this site. PayPal tells us that a payment was made, with its amount and reference.', 'wp-ultra-simple-paypal-shopping-cart') . '</p>'
        . '<p>' . esc_html__('If you fill in the customer form before paying, the details you type (such as your name and e-mail address) are kept so we can contact you about your order. You can ask us for a copy of these details or for their deletion at any time.', 'wp-ultra-simple-paypal-shopping-cart') . '</p>';
    wp_add_privacy_policy_content(__('Ultra Simple PayPal Shopping Cart', 'wp-ultra-simple-paypal-shopping-cart'), wp_kses_post($content));
}
add_action('admin_init', 'wpussc_add_privacy_policy_content');

/**
 * Registers the personal data exporter.
 *
 * @since 6.1.0
 * @param array $exporters Registered exporters.
 * @return array
 */
function wpussc_register_privacy_exporter($exporters)
{
    $exporters['wp-ultra-simple-paypal-shopping-cart'] = array(
        'exporter_friendly_name' => __('Shopping cart customer form', 'wp-ultra-simple-paypal-shopping-cart'),
        'callback'               => 'wpussc_privacy_exporter',
    );
    return $exporters;
}
add_filter('wp_privacy_personal_data_exporters', 'wpussc_register_privacy_exporter');

/**
 * Exports the contacts matching an e-mail address.
 *
 * @since 6.1.0
 * @param string $email_address E-mail address.
 * @return array
 */
function wpussc_privacy_exporter($email_address)
{
    global $wpdb;

    $items = array();
    if (wpussc_contacts_table_exists()) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- plugin's own table.
        $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE email = %s', wpussc_contacts_table(), $email_address), ARRAY_A);
        $labels = array(
            'date_created' => __('Date', 'wp-ultra-simple-paypal-shopping-cart'),
            'firstName'    => __('First Name', 'wp-ultra-simple-paypal-shopping-cart'),
            'LastName'     => __('Last Name', 'wp-ultra-simple-paypal-shopping-cart'),
            'email'        => __('Email', 'wp-ultra-simple-paypal-shopping-cart'),
            'phone'        => __('Phone Number', 'wp-ultra-simple-paypal-shopping-cart'),
            'street'       => __('Street', 'wp-ultra-simple-paypal-shopping-cart'),
            'complement'   => __('Complement', 'wp-ultra-simple-paypal-shopping-cart'),
            'city'         => __('City', 'wp-ultra-simple-paypal-shopping-cart'),
            'zip'          => __('Zip Code', 'wp-ultra-simple-paypal-shopping-cart'),
            'country'      => __('Country', 'wp-ultra-simple-paypal-shopping-cart'),
            'msg'          => __('Message', 'wp-ultra-simple-paypal-shopping-cart'),
            'cart'         => __('Shopping Cart', 'wp-ultra-simple-paypal-shopping-cart'),
        );
        foreach ((array) $rows as $row) {
            $data = array();
            foreach ($labels as $column => $label) {
                if (isset($row[$column]) && $row[$column] !== '') {
                    $data[] = array('name' => $label, 'value' => $row[$column]);
                }
            }
            $items[] = array(
                'group_id'    => 'wpussc-contacts',
                'group_label' => __('Shopping cart customer form', 'wp-ultra-simple-paypal-shopping-cart'),
                'item_id'     => 'wpussc-contact-' . (int) $row['id'],
                'data'        => $data,
            );
        }
    }

    return array('data' => $items, 'done' => true);
}

/**
 * Registers the personal data eraser.
 *
 * @since 6.1.0
 * @param array $erasers Registered erasers.
 * @return array
 */
function wpussc_register_privacy_eraser($erasers)
{
    $erasers['wp-ultra-simple-paypal-shopping-cart'] = array(
        'eraser_friendly_name' => __('Shopping cart customer form', 'wp-ultra-simple-paypal-shopping-cart'),
        'callback'             => 'wpussc_privacy_eraser',
    );
    return $erasers;
}
add_filter('wp_privacy_personal_data_erasers', 'wpussc_register_privacy_eraser');

/**
 * Deletes the contacts matching an e-mail address.
 *
 * @since 6.1.0
 * @param string $email_address E-mail address.
 * @return array
 */
function wpussc_privacy_eraser($email_address)
{
    global $wpdb;

    $removed = 0;
    if (wpussc_contacts_table_exists()) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- plugin's own table.
        $removed = (int) $wpdb->delete(wpussc_contacts_table(), array('email' => $email_address), array('%s'));
    }

    return array(
        'items_removed'  => $removed > 0,
        'items_retained' => false,
        'messages'       => array(),
        'done'           => true,
    );
}
