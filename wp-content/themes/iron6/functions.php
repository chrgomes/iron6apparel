<?php
/**
 * Iron 6 theme.
 *
 * @package Iron6
 */

defined( 'ABSPATH' ) || exit;

define( 'I6T_VERSION', '1.0.1' );

require get_template_directory() . '/inc/setup.php';
require get_template_directory() . '/inc/customizer.php';
if ( class_exists( 'WooCommerce' ) ) {
	require get_template_directory() . '/inc/woocommerce.php';
	require get_template_directory() . '/inc/filters.php';
}
