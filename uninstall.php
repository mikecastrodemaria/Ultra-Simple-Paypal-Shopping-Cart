<?php
/**
 * Runs when the plugin is deleted from the WordPress admin.
 *
 * Removes the data that only makes sense with the plugin: customer details
 * collected by the built-in form, discount codes and debug logs. Display
 * settings are left in place so a reinstall keeps the shop configuration.
 *
 * @package WP_Ultra_Simple_PayPal_Shopping_Cart
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange -- dropping the plugin's own tables, names built from $wpdb->prefix only.
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}wpussc_form_submited");
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}wpussc_discount_codes");
// phpcs:enable

delete_option('wpussc_form_db_version');
delete_option('form_submission_email');
delete_option('wpussc_payment_log');
delete_option('wpussc_last_connection_test');
delete_option('wpussc_form_require_consent');
delete_option('wpussc_form_consent_text');
delete_option('wpussc_form_storage');
delete_option('wpussc_form_retention_days');
delete_option('wpussc_reassurance_enabled');
delete_option('wpussc_reassurance_text');
delete_option('wpussc_support_author');
wp_clear_scheduled_hook('wpussc_daily_cleanup');

$wpussc_uploads = wp_get_upload_dir();
$wpussc_log_dir = trailingslashit($wpussc_uploads['basedir']) . 'wpussc-logs';
if (is_dir($wpussc_log_dir)) {
    require_once ABSPATH . 'wp-admin/includes/file.php';
    global $wp_filesystem;
    if (WP_Filesystem()) {
        $wp_filesystem->delete($wpussc_log_dir, true);
    }
}
