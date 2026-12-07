<?php
/**
 * Where the cart session is started (wpussc_needs_session).
 */

require __DIR__ . '/bootstrap.php';
load_function('wp_ultra_simple_shopping_cart.php', 'wpussc_needs_session');

/** Describes one request and asks the plugin whether it wants the session. */
function needs_session($request)
{
    $request += array(
        'script' => 'index.php', 'uri' => '/', 'method' => 'GET', 'get' => array(), 'post' => array(),
        'cookie' => false, 'admin' => false, 'ajax' => false, 'cron' => false,
    );
    $_SERVER['SCRIPT_NAME']    = '/' . $request['script'];
    $_SERVER['REQUEST_URI']    = $request['uri'];
    $_SERVER['REQUEST_METHOD'] = $request['method'];
    $_GET    = $request['get'];
    $_POST   = $request['post'];
    $_COOKIE = $request['cookie'] ? array(session_name() => 'abc') : array();
    $GLOBALS['wpussc_test']['is_admin']   = $request['admin'];
    $GLOBALS['wpussc_test']['doing_ajax'] = $request['ajax'];
    $GLOBALS['wpussc_test']['doing_cron'] = $request['cron'];
    return wpussc_needs_session();
}

check(needs_session(array('uri' => '/shop/')) === false, 'visitor without a cart browsing a page: no session (page stays cacheable)');
check(needs_session(array('uri' => '/shop/', 'cookie' => true)) === true, 'visitor who already has a cart: session');
check(needs_session(array('uri' => '/shop/', 'method' => 'POST', 'post' => array('addcart' => '1'))) === true, 'add to cart (form sent): session');

$form = array('script' => 'wp-admin/admin-post.php', 'uri' => '/wp-admin/admin-post.php', 'method' => 'POST', 'admin' => true, 'post' => array('action' => 'wpussc_checkout_form'));
check(needs_session($form + array('cookie' => true)) === true, 'customer form with a cart: session');
check(needs_session($form) === false, 'customer form without a cart: no session');

check(needs_session(array('script' => 'wp-admin/site-health.php', 'uri' => '/wp-admin/site-health.php', 'admin' => true, 'cookie' => true)) === false, 'Site Health screen: no session');
check(needs_session(array('script' => 'wp-admin/admin-post.php', 'uri' => '/wp-admin/admin-post.php', 'method' => 'POST', 'admin' => true, 'cookie' => true, 'post' => array('action' => 'wpussc_test_paypal'))) === false, 'other admin actions: no session');
check(needs_session(array('script' => 'wp-admin/admin-ajax.php', 'uri' => '/wp-admin/admin-ajax.php', 'admin' => true, 'ajax' => true, 'cookie' => true)) === false, 'AJAX: no session');
check(needs_session(array('script' => 'wp-cron.php', 'uri' => '/wp-cron.php', 'cron' => true, 'cookie' => true)) === false, 'cron: no session');
check(needs_session(array('uri' => '/wp-json/wp-site-health/v1/tests/loopback-requests', 'cookie' => true)) === false, 'REST API (pretty URL): no session');
check(needs_session(array('uri' => '/?rest_route=/wp/v2/posts', 'get' => array('rest_route' => '/wp/v2/posts'), 'cookie' => true)) === false, 'REST API (plain URL): no session');
check(needs_session(array('uri' => '/?wpussc_ipn=1', 'method' => 'POST', 'get' => array('wpussc_ipn' => '1'), 'post' => array('txn_id' => 'TX1'))) === false, 'PayPal notification (IPN): no session');
