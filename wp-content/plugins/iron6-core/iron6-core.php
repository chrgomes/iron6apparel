<?php
/**
 * Plugin Name:       Iron 6 Core
 * Description:       Iron 6 Apparel business functionality that WooCommerce does not provide: stock ledger, returns, management dashboard, audit log, newsletter consent, analytics and store setup.
 * Version:           1.0.1
 * Requires at least: 6.8
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * Author:            Iron 6 Apparel
 * Text Domain:       iron6-core
 * WC requires at least: 10.2
 * WC tested up to:   11.4
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

define( 'I6_VERSION', '1.0.1' );
define( 'I6_FILE', __FILE__ );
define( 'I6_DIR', plugin_dir_path( __FILE__ ) );
define( 'I6_URL', plugin_dir_url( __FILE__ ) );

require_once I6_DIR . 'includes/functions.php';
require_once I6_DIR . 'includes/class-i6-install.php';
require_once I6_DIR . 'includes/class-i6-audit.php';

register_activation_hook( __FILE__, array( 'I6_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'I6_Install', 'deactivate' ) );

// Declare support for High-Performance Order Storage.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		foreach ( array( 'security', 'stock-movements', 'inventory', 'returns', 'reporting', 'newsletter', 'integrations', 'seo', 'setup', 'dashboard', 'admin' ) as $module ) {
			require_once I6_DIR . "includes/class-i6-{$module}.php";
		}
		require_once I6_DIR . 'public/product-customizations.php';
		require_once I6_DIR . 'public/checkout-customizations.php';
		require_once I6_DIR . 'public/contact-form.php';

		I6_Install::maybe_upgrade();
		I6_Audit::init();
		I6_Security::init();
		I6_Stock_Movements::init();
		I6_Returns::init();
		I6_Newsletter::init();
		I6_Integrations::init();
		I6_SEO::init();
		I6_Setup::init();
		if ( is_admin() ) {
			I6_Admin::init();
		}
	}
);
