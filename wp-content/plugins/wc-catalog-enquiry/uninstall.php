<?php
/**
 * Plugin Uninstall Handler
 *
 * Cleans up options and custom database tables upon uninstallation
 * according to the administrator's configured data retention setting.
 *
 * @package WCCE
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$settings = get_option( 'wcce_settings', array() );

// Only delete database records if the administrator explicitly enabled data deletion.
if ( isset( $settings['delete_data_on_uninstall'] ) && 'yes' === $settings['delete_data_on_uninstall'] ) {
	global $wpdb;

	// Drop custom enquiries database table.
	$table_name = $wpdb->prefix . 'wcce_enquiries';
	$wpdb->query( "DROP TABLE IF EXISTS {$table_name}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	// Delete configuration options.
	delete_option( 'wcce_settings' );
	delete_option( 'wcce_db_version' );
	delete_transient( 'wcce_cache_catalog_categories' );
}
