<?php
/**
 * Runs when the plugin is deleted. Business records are kept unless the owner chose otherwise.
 *
 * @package Iron6Core
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'i6_daily' );
$i6_options = (array) get_option( 'i6_settings', array() );
if ( empty( $i6_options['delete_on_remove'] ) ) {
	return;
}
global $wpdb;
foreach ( array( 'warehouse_locations', 'stock_movements', 'returns', 'audit_logs', 'subscribers' ) as $i6_name ) {
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'i6_' . $i6_name ) ); // phpcs:ignore WordPress.DB
}
delete_option( 'i6_settings' );
delete_option( 'i6_db_version' );
