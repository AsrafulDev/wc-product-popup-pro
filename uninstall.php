<?php
/**
 * Uninstall - WC Product Popup Pro
 *
 * This file runs when the plugin is deleted via the WordPress admin.
 *
 * @package WC_Product_Popup_Pro
 * @since   1.0.0
 */

// If uninstall not called from WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Delete plugin options.
delete_option( 'wcppp_settings' );

// Delete any transients.
global $wpdb;
$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
        '_transient_wcppp_%'
    )
);
$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
        '_transient_timeout_wcppp_%'
    )
);
