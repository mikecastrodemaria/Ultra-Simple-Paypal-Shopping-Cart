<?php
/**
 * PayPal notification (IPN) and payment journal.
 */

require __DIR__ . '/bootstrap.php';
require WPUSSC_ROOT . '/paypal.php';
require WPUSSC_ROOT . '/wpussc-dashboard.php';

$t = &$GLOBALS['wpussc_test'];
$t['options'] += array(
    'cart_paypal_email'     => 'shop@example.com',
    'is_sandbox'            => '1',
    'cart_payment_currency' => 'EUR',
);

/** Registers a pending order the way the cart does and returns its reference. */
function pending_order($amount)
{
    $_SESSION = array();
    preg_match('/value="([^"]+)"/', wpussc_register_pending_order($amount, 'EUR'), $m);
    return $m[1];
}

/** Plays one notification through the listener. */
function notify($post)
{
    $_POST    = $post;
    $listener = new WPUSSC_PayPal_IPN(true, false);
    return $listener->verify() && $listener->process();
}

// A payment that matches the order.
$paid = array(
    'txn_id'         => 'TX123',
    'payment_status' => 'Completed',
    'mc_gross'       => '25.00',
    'mc_currency'    => 'EUR',
    'receiver_email' => 'shop@example.com',
    'invoice'        => pending_order(25.00),
    'payer_email'    => 'buyer@example.com',
    'first_name'     => 'Jean',
);
check(notify($paid), 'a payment matching the order is accepted');

$log = wpussc_get_payment_log();
check(
    count($log) === 1 && $log[0]['result'] === 'verified' && $log[0]['txn_id'] === 'TX123' && $log[0]['amount'] === 25.0 && $log[0]['sandbox'],
    'the payment is written to the journal'
);
check(
    array_keys($log[0]) === array('time', 'txn_id', 'amount', 'currency', 'status', 'result', 'note', 'sandbox')
    && strpos(json_encode($log), 'buyer@') === false
    && strpos(json_encode($log), 'Jean') === false,
    'the journal holds no customer name or e-mail'
);

notify($paid);
check(count(wpussc_get_payment_log()) === 1, 'the same notification sent twice is journaled once');

// Paid less than the order.
$underpaid = array(
    'txn_id'         => 'TX124',
    'payment_status' => 'Completed',
    'mc_gross'       => '1.00',
    'mc_currency'    => 'EUR',
    'receiver_email' => 'shop@example.com',
    'invoice'        => pending_order(99.00),
);
check(notify($underpaid) === false, 'an underpaid order is refused');
$log = wpussc_get_payment_log();
check(
    $log[0]['result'] === 'mismatch' && strpos($log[0]['note'], 'amount paid') !== false && count($t['mails']) === 1,
    'the mismatch is journaled and the shop owner is warned by e-mail'
);

// Payment not completed yet.
notify(array('txn_id' => 'TX125', 'payment_status' => 'Pending', 'mc_gross' => '5', 'mc_currency' => 'EUR'));
$log = wpussc_get_payment_log();
check($log[0]['status'] === 'Pending' && $log[0]['result'] === 'other', 'a pending payment is journaled as such');

// PayPal does not recognise the notification.
$t['http_body'] = 'INVALID';
$accepted = notify(array('txn_id' => 'FORGED', 'payment_status' => 'Completed', 'mc_gross' => '5', 'mc_currency' => 'EUR'));
check(!$accepted && count(wpussc_get_payment_log()) === 3, 'a notification PayPal does not confirm leaves no trace');

// Journal size.
for ($i = 0; $i < 250; $i++) {
    wpussc_log_payment(array('txn_id' => "B$i", 'amount' => 1, 'currency' => 'EUR', 'status' => 'Completed', 'result' => 'verified'));
}
$log = wpussc_get_payment_log();
check(count($log) === 200 && $log[0]['txn_id'] === 'B249', 'the journal keeps the 200 latest lines, newest first');
