<?php
// Remove the plugin's options and cached App Store data (and any Google Play cache left by version 1.0.x).
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
delete_option( 'sextanta_app_card_credit' );
delete_option( 'sextanta_app_card_credit_asked' );
delete_option( 'sextanta_app_card_display' );
global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_sextanta\\_app\\_%' OR option_name LIKE '\\_transient\\_timeout\\_sextanta\\_app\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
