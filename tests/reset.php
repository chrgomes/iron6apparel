<?php
/**
 * Prepares a TEST site for tests/e2e.js: payment, discount code, stock and store visibility.
 *
 * @package Iron6
 */

// phpcs:disable
if ( 'production' === wp_get_environment_type() ) {
	WP_CLI::error( 'Refusing to run on a production site.' );
}
update_option( 'woocommerce_coming_soon', 'no' );
update_option( 'woocommerce_cod_settings', array( 'enabled' => 'yes', 'title' => 'Cash on delivery (test)', 'description' => '', 'instructions' => '', 'enable_for_methods' => array(), 'enable_for_virtual' => 'yes' ) );
if ( ! wc_get_coupon_id_by_code( 'test10' ) ) {
	$c = new WC_Coupon();
	$c->set_code( 'test10' );
	$c->set_discount_type( 'percent' );
	$c->set_amount( 10 );
	$c->save();
}
foreach ( array( 'I6-M-SHT-005-BLK-M' => 20, 'I6-A-BAG-001-BLK' => 20, 'I6-M-TEE-001-CHR-M' => 20, 'I6-M-TEE-001-BLK-S' => 0 ) as $sku => $qty ) {
	$result = I6_Inventory::adjust( $sku, 'set', $qty, 'count', 0, 'Test reset' );
	if ( is_wp_error( $result ) ) {
		WP_CLI::error( "$sku: " . $result->get_error_message() );
	}
}
$GLOBALS['wpdb']->query( "DELETE FROM {$GLOBALS['wpdb']->options} WHERE option_name LIKE '\_transient%i6\_t\_%'" );
WP_CLI::success( 'Test site is ready.' );
