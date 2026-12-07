<?php
/**
 * "Activity" tab, contacts export, checklist, customer form.
 */

require __DIR__ . '/bootstrap.php';

$wpdb       = new WPUSSC_Test_DB();
$wpdb->rows = array(
    array(
        'id' => 3, 'date_created' => '2026-11-30 10:00:00', 'firstName' => '<b>Ana</b>', 'LastName' => 'Diaz',
        'email' => 'ana@example.com', 'phone' => '', 'cart' => '1 x Mug', 'street' => '', 'complement' => '',
        'city' => '', 'zip' => '', 'country' => '', 'msg' => '',
    ),
);

require WPUSSC_ROOT . '/paypal.php';
require WPUSSC_ROOT . '/wpussc-form.php';
require WPUSSC_ROOT . '/wpussc-wizard.php';
require WPUSSC_ROOT . '/wpussc-dashboard.php';

$t = &$GLOBALS['wpussc_test'];
$t['options']['cart_paypal_email']     = 'shop@example.com';
$t['options']['is_sandbox']            = '1';
$t['options']['cart_payment_currency'] = 'EUR';
$t['options']['wp_cart_enable_debug']  = '';

// Checklist: e-mail, currency, connection test, payment received, mode, customer details.
$states = array_column(wpussc_get_checklist(), 0);
check(
    $states === array('ok', 'ok', 'todo', 'todo', 'info', 'info'),
    'checklist of a configured shop that never sold: ' . implode(', ', $states)
);
$t['options']['wpussc_form_storage'] = 'email';
$states = array_column(wpussc_get_checklist(), 0);
check($states[5] === 'todo', '"e-mail only" mode without a recipient address is flagged');
unset($t['options']['wpussc_form_storage']);

// Activity tab.
wpussc_log_payment(array(
    'txn_id' => 'TX9', 'amount' => '12.5', 'currency' => 'EUR', 'status' => 'Completed',
    'result' => 'mismatch', 'note' => 'amount paid 1 instead of 12.50',
));
ob_start();
wpussc_render_activity_tab();
$html = ob_get_clean();

check(
    strpos($html, 'id="tabs-7"') !== false && strpos($html, 'TX9') !== false && strpos($html, 'To check before shipping') !== false,
    'the tab shows the journal and flags the payment to check'
);
check(strpos($html, 'paypal.com/activity/payment/TX9') !== false, 'each payment links to PayPal');
check(
    strpos($html, '&lt;b&gt;Ana&lt;/b&gt; Diaz') !== false && strpos($html, '<b>Ana') === false,
    'contact values are escaped'
);
check(
    substr_count($html, '<form') > 0 && substr_count($html, '<form') === substr_count($html, 'name="_wpnonce"'),
    'every action form of the tab carries a nonce'
);
check(strpos($html, 'page=wpussc-wizard') !== false, 'the tab links to the product wizard');
$states = array_column(wpussc_get_checklist(), 0);
check($states[3] === 'ok', 'the checklist ticks "payment confirmed" once the journal has a line');

// CSV export.
check(
    wpussc_csv_cell('=SUM(A1)') === '"\'=SUM(A1)"' && wpussc_csv_cell('a "b"') === '"a ""b"""',
    'CSV cells are quoted and spreadsheet formulas neutralised'
);

// Reassurance notice.
check(wpussc_reassurance_html() === '', 'the reassurance notice is off by default');
$t['options']['wpussc_reassurance_enabled'] = '1';
check(strpos(wpussc_reassurance_html(), 'Secure payment by PayPal') !== false, 'the reassurance notice shows once enabled');

// Privacy settings and customer form.
check(strpos(wpussc_privacy_settings_rows(), 'name="wpussc_form_retention_days"') !== false, 'the privacy settings rows render');

$form = wpussc_render_checkout_form('https://shop.test/cart/');
check(strpos($form, 'name="wpussc_consent"') !== false && strpos($form, 'required') !== false, 'the customer form has a required consent box');
check(
    strpos($form, 'name="tel"') === false && strpos($form, 'street-address') === false && strpos($form, 'name="email"') !== false,
    'on a new install the form only asks for a name and an e-mail'
);
$t['options']['wpussc_form_require_consent'] = '';
check(strpos(wpussc_render_checkout_form('https://shop.test/cart/'), 'wpussc_consent') === false, 'the consent box can be turned off');

// "Support the author": partner codes are opt-in.
check(wpussc_partner_fields() === '', 'no partner code is sent to PayPal by default');
$_POST = array('wpussc_support_author' => '1');
wpussc_privacy_save_settings();
$fields = wpussc_partner_fields();
check(strpos($fields, 'name="mrb"') !== false && strpos($fields, 'name="bn"') !== false, 'the partner codes are sent once "Support the author" is ticked');
$_POST = array();
wpussc_privacy_save_settings();
check(wpussc_partner_fields() === '', 'unticking the box removes the partner codes');
