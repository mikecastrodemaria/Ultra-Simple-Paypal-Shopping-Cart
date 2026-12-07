<?php
/**
 * PayPal IPN (Instant Payment Notification) listener.
 *
 * PayPal calls the site back after a payment. The notification is checked with
 * PayPal, then compared with the order this site registered when the checkout
 * button was displayed (amount, currency and receiver). The listener runs inside
 * WordPress through the "?wpussc_ipn=1" URL: this file is never requested directly.
 *
 * @package WP_Ultra_Simple_PayPal_Shopping_Cart
 */

// Prevent direct access to this file.
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Returns the URL PayPal must notify.
 *
 * @since 6.0.0
 * @return string
 */
function wpussc_get_ipn_url()
{
    return add_query_arg('wpussc_ipn', '1', home_url('/'));
}

/**
 * Remembers the order about to be sent to PayPal and returns the hidden field
 * carrying its reference. The IPN listener uses it to check the paid amount.
 *
 * @since 6.0.0
 * @param float  $total         Expected total, shipping, tax and discount included.
 * @param string $currency      Currency code.
 * @param string $discount_code Discount code applied to the order, "" when none.
 * @return string HTML of the hidden "invoice" field, "" when the order could not be stored.
 */
function wpussc_register_pending_order($total, $currency, $discount_code = '')
{
    $order = array(
        'total'    => round((float) $total, 2),
        'currency' => (string) $currency,
        'discount' => (string) $discount_code,
    );
    $fingerprint = md5(wp_json_encode($order));

    // One reference per cart state: the database is only written when the cart changes.
    if (
        empty($_SESSION['wpussc_order']['id']) ||
        empty($_SESSION['wpussc_order']['fingerprint']) ||
        $_SESSION['wpussc_order']['fingerprint'] !== $fingerprint
    ) {
        if (!empty($_SESSION['wpussc_order']['id'])) {
            // The cart changed: the previous reference is obsolete.
            delete_transient('wpussc_order_' . sanitize_key($_SESSION['wpussc_order']['id']));
        }
        $reference = 'wpussc-' . strtolower(wp_generate_password(20, false));
        if (!set_transient('wpussc_order_' . $reference, $order, 2 * DAY_IN_SECONDS)) {
            return '';
        }
        $_SESSION['wpussc_order'] = array(
            'id'          => $reference,
            'fingerprint' => $fingerprint,
        );
    }

    return '<input type="hidden" name="invoice" value="' . esc_attr(sanitize_key($_SESSION['wpussc_order']['id'])) . '" >';
}

/**
 * Checks and processes PayPal notifications.
 */
class WPUSSC_PayPal_IPN
{
    /** Size above which the debug log is trimmed to its most recent half. */
    const LOG_MAX_BYTES = 262144;

    /** @var string PayPal endpoint used to verify the notification. */
    private $paypal_url = 'https://ipnpb.paypal.com/cgi-bin/webscr';

    /** @var bool Whether the debug log is enabled. */
    private $log_enabled = false;

    /** @var array Sanitized notification fields. */
    private $data = array();

    /**
     * @param bool $sandbox Use the PayPal sandbox.
     * @param bool $log     Write a debug log.
     */
    public function __construct($sandbox = false, $log = false)
    {
        if ($sandbox) {
            $this->paypal_url = 'https://ipnpb.sandbox.paypal.com/cgi-bin/webscr';
        }
        $this->log_enabled = (bool) $log;
    }

    /**
     * Path of the debug log. Its name is not guessable, for servers that
     * ignore .htaccess files.
     *
     * @since 6.1.0
     * @return string
     */
    public static function log_file()
    {
        $uploads = wp_get_upload_dir();
        return trailingslashit($uploads['basedir']) . 'wpussc-logs/ipn-' . substr(hash_hmac('sha256', 'wpussc-ipn-log', wp_salt('auth')), 0, 20) . '.log';
    }

    /**
     * Adds the payment to the journal of the "Activity" tab.
     *
     * @since 6.1.0
     * @param string $result verified, mismatch or other.
     * @param string $note   Differences found, "" when none.
     * @return void
     */
    private function journal($result, $note = '')
    {
        if (!function_exists('wpussc_log_payment')) {
            return;
        }
        wpussc_log_payment(array(
            'txn_id'   => $this->get('txn_id'),
            'amount'   => $this->get('mc_gross'),
            'currency' => $this->get('mc_currency'),
            'status'   => $this->get('payment_status'),
            'result'   => $result,
            'note'     => $note,
        ));
    }

    /**
     * Appends a line to the debug log, stored in a protected uploads sub-folder.
     *
     * @param string $message Message.
     * @param bool   $success Whether the message reports a success.
     * @return void
     */
    public function log($message, $success = true)
    {
        if (!$this->log_enabled) {
            return;
        }
        $filesystem = $this->filesystem();
        if (!$filesystem) {
            return;
        }
        $file = self::log_file();
        $dir = dirname($file);
        if (!$filesystem->is_dir($dir) && !wp_mkdir_p($dir)) {
            return;
        }
        if (!$filesystem->exists($dir . '/.htaccess')) {
            $filesystem->put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n", FS_CHMOD_FILE);
            $filesystem->put_contents($dir . '/index.php', "<?php\n// Silence is golden.\n", FS_CHMOD_FILE);
        }
        $line = sprintf("[%s] [%s] %s\n", current_time('mysql'), $success ? 'SUCCESS' : 'ERROR', $message);

        // WP_Filesystem cannot append: the log is read back and rewritten, so it is kept small.
        $existing = $filesystem->exists($file) ? (string) $filesystem->get_contents($file) : '';
        if (strlen($existing) > self::LOG_MAX_BYTES) {
            // Keep the most recent half, cut on a line boundary.
            $existing = substr($existing, -(int) (self::LOG_MAX_BYTES / 2));
            $newline = strpos($existing, "\n");
            $existing = $newline === false ? '' : substr($existing, $newline + 1);
        }
        $filesystem->put_contents($file, $existing . $line, FS_CHMOD_FILE);
    }

    /**
     * Returns the WordPress filesystem, or null when it cannot write directly
     * (FTP or SSH credentials required): the log is then skipped.
     *
     * @return WP_Filesystem_Base|null
     */
    private function filesystem()
    {
        global $wp_filesystem;

        if (!function_exists('WP_Filesystem')) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        if (!WP_Filesystem() || !is_object($wp_filesystem) || $wp_filesystem->method !== 'direct') {
            return null;
        }
        return $wp_filesystem;
    }

    /**
     * Asks PayPal whether the notification is genuine.
     *
     * @return bool
     */
    public function verify()
    {
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- server to server call from PayPal, authenticated by the verification request below.
        if (empty($_POST)) {
            $this->log('No POST data received.', false);
            return false;
        }

        $body = array('cmd' => '_notify-validate');
        foreach (wp_unslash($_POST) as $field => $value) {
            if (!is_scalar($value)) {
                continue;
            }
            // PayPal expects its own values back, untouched.
            $body[(string) $field] = (string) $value;
            $this->data[sanitize_key($field)] = sanitize_text_field((string) $value);
        }
        // phpcs:enable WordPress.Security.NonceVerification.Missing

        wpussc_close_session();
        $response = wp_remote_post(
            $this->paypal_url,
            array(
                'timeout'     => 30,
                'httpversion' => '1.1',
                'user-agent'  => 'WPUSSC/' . WUSPSC_VERSION,
                'body'        => $body,
                'sslverify'   => true,
            )
        );

        if (is_wp_error($response)) {
            $this->log('Connection to PayPal failed: ' . $response->get_error_message(), false);
            return false;
        }

        if (trim(wp_remote_retrieve_body($response)) === 'VERIFIED') {
            $this->log('IPN verified by PayPal.');
            return true;
        }

        $this->log('IPN refused by PayPal.', false);
        return false;
    }

    /**
     * Returns a notification field.
     *
     * @param string $key Field name.
     * @return string
     */
    private function get($key)
    {
        return isset($this->data[$key]) ? $this->data[$key] : '';
    }

    /**
     * Compares the verified notification with the order registered by this site.
     *
     * @return bool True when the payment matches the order.
     */
    public function process()
    {
        $txn_id = $this->get('txn_id');
        $status = $this->get('payment_status');
        $this->log(sprintf('Transaction %s, status %s, gross %s %s.', $txn_id, $status, $this->get('mc_gross'), $this->get('mc_currency')));

        if ($status !== 'Completed') {
            // Pending, refunded, reversed...: nothing to validate yet.
            $this->journal('other');
            return false;
        }

        // Each transaction is processed once, PayPal may repeat a notification.
        if ($txn_id !== '' && get_transient('wpussc_txn_' . md5($txn_id))) {
            $this->log('Transaction already processed.');
            return true;
        }

        $problems = array();

        $expected_receiver = strtolower(trim((string) get_option('cart_paypal_email')));
        $receivers = array(strtolower($this->get('receiver_email')), strtolower($this->get('business')));
        if ($expected_receiver !== '' && !in_array($expected_receiver, $receivers, true)) {
            $problems[] = sprintf('payment received by %s instead of %s', $this->get('receiver_email'), $expected_receiver);
        }

        $reference = $this->get('invoice');
        $order = preg_match('/^wpussc-[a-z0-9]{20}$/', $reference) ? get_transient('wpussc_order_' . $reference) : false;

        if (!is_array($order)) {
            $problems[] = 'no matching order registered by this site';
        } else {
            if (strtoupper($order['currency']) !== strtoupper($this->get('mc_currency'))) {
                $problems[] = sprintf('currency %s instead of %s', $this->get('mc_currency'), $order['currency']);
            }
            // Only an underpayment is suspicious: PayPal may add shipping or tax set in the merchant profile.
            if ((float) $this->get('mc_gross') < (float) $order['total'] - 0.05) {
                $problems[] = sprintf('amount paid %s instead of %s', $this->get('mc_gross'), number_format((float) $order['total'], 2, '.', ''));
            }
        }

        if (!empty($problems)) {
            $this->log('Payment mismatch: ' . implode('; ', $problems), false);
            $this->journal('mismatch', implode('; ', $problems));
            $this->alert($problems);
            /**
             * Fires when a verified PayPal payment does not match the order registered by the site.
             *
             * @since 6.0.0
             * @param array $data     Notification fields.
             * @param array $problems Human readable list of differences.
             */
            do_action('wpussc_payment_mismatch', $this->data, $problems);
            return false;
        }

        set_transient('wpussc_txn_' . md5($txn_id), 1, 30 * DAY_IN_SECONDS);
        delete_transient('wpussc_order_' . $reference);

        if (!empty($order['discount']) && function_exists('wpussc_increment_discount_usage')) {
            wpussc_increment_discount_usage($order['discount']);
        }

        $this->register_affiliate_sale();
        $this->log('Payment matches the registered order.');
        $this->journal('verified');

        /**
         * Fires when a verified PayPal payment matches the order registered by the site.
         *
         * @since 6.0.0
         * @param array $data  Notification fields.
         * @param array $order Registered order (total, currency, discount).
         */
        do_action('wpussc_payment_verified', $this->data, $order);
        return true;
    }

    /**
     * Warns the site administrator about a payment that does not match its order.
     *
     * @param array $problems Human readable list of differences.
     * @return void
     */
    private function alert($problems)
    {
        /**
         * Filters whether an e-mail is sent when a payment does not match its order.
         *
         * @since 6.0.0
         * @param bool $send Default true.
         */
        if (!apply_filters('wpussc_send_mismatch_alert', true)) {
            return;
        }
        $message = sprintf(
            /* translators: 1: PayPal transaction ID, 2: list of differences. */
            __("A PayPal payment does not match the order registered by your site. Check it in your PayPal account before shipping.\n\nTransaction: %1\$s\nDifferences: %2\$s", 'wp-ultra-simple-paypal-shopping-cart'),
            $this->get('txn_id'),
            implode('; ', $problems)
        );
        wp_mail(
            get_option('admin_email'),
            sprintf(
                /* translators: %s: site name. */
                __('[%s] PayPal payment to check', 'wp-ultra-simple-paypal-shopping-cart'),
                wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES)
            ),
            $message
        );
    }

    /**
     * Registers the sale in WP Affiliate Platform, when that plugin is used.
     *
     * @return void
     */
    private function register_affiliate_sale()
    {
        global $wpdb;

        $referrer = $this->get('custom');
        if (!function_exists('wp_aff_platform_install') || $referrer === '') {
            return;
        }

        // phpcs:disable WordPress.DB.DirectDatabaseQuery -- tables owned by the WP Affiliate Platform plugin, no API available.
        $affiliates_table = $wpdb->prefix . 'affiliates_tbl';
        $sales_table = $wpdb->prefix . 'affiliates_sales_tbl';
        $affiliate = $wpdb->get_row($wpdb->prepare("SELECT * FROM %i WHERE refid = %s", $affiliates_table, $referrer));
        if (!$affiliate) {
            $this->log('No affiliate found for referrer: ' . $referrer, false);
            return;
        }

        $sale_amount = (float) $this->get('mc_gross');
        $wpdb->insert(
            $sales_table,
            array(
                'refid'       => $referrer,
                'date'        => current_time('mysql'),
                'time'        => current_time('mysql'),
                'payment'     => '',
                'sale_amount' => $sale_amount,
                'commission'  => ($sale_amount * (float) $affiliate->commissionlevel) / 100,
            ),
            array('%s', '%s', '%s', '%s', '%f', '%f')
        );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery
        $this->log('Affiliate sale registered for referrer: ' . $referrer);
    }
}

/**
 * Runs the IPN listener when PayPal calls "?wpussc_ipn=1".
 *
 * @since 6.0.0
 * @return void
 */
function wpussc_handle_ipn()
{
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public endpoint called by PayPal.
    if (empty($_GET['wpussc_ipn'])) {
        return;
    }

    $listener = new WPUSSC_PayPal_IPN(
        get_option('is_sandbox') == '1',
        !empty(get_option('wp_cart_enable_debug'))
    );

    if ($listener->verify()) {
        $listener->process();
    }

    // PayPal only expects an empty 200 response.
    status_header(200);
    nocache_headers();
    exit;
}
add_action('init', 'wpussc_handle_ipn', 2);
