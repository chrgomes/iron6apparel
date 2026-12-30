<?php
/**
 * Admin menu, screens and form handlers.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin.
 */
class I6_Admin {

	const CAP = 'manage_woocommerce';

	/** Hooks. */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 56 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_i6_adjust_stock', array( __CLASS__, 'adjust_stock' ) );
		add_action( 'admin_post_i6_add_location', array( __CLASS__, 'add_location' ) );
		add_action( 'admin_post_i6_return_status', array( __CLASS__, 'return_status' ) );
		add_action( 'admin_post_i6_settings', array( __CLASS__, 'save_settings' ) );
		add_action( 'admin_post_i6_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_notices', array( __CLASS__, 'logo_notice' ) );
	}

	/** Screens. */
	public static function screens(): array {
		return array(
			'iron6'           => array( __( 'Dashboard', 'iron6-core' ), 'dashboard', self::CAP ),
			'iron6-reports'   => array( __( 'Reports', 'iron6-core' ), 'reports', self::CAP ),
			'iron6-inventory' => array( __( 'Inventory', 'iron6-core' ), 'inventory', self::CAP ),
			'iron6-returns'   => array( __( 'Returns', 'iron6-core' ), 'returns', self::CAP ),
			'iron6-customers' => array( __( 'Customers', 'iron6-core' ), 'customers', self::CAP ),
			'iron6-news'      => array( __( 'Newsletter', 'iron6-core' ), 'subscribers', self::CAP ),
			'iron6-audit'     => array( __( 'Audit log', 'iron6-core' ), 'audit', 'manage_options' ),
			'iron6-settings'  => array( __( 'Settings and setup', 'iron6-core' ), 'settings', 'manage_options' ),
		);
	}

	/** Register the menu. */
	public static function menu(): void {
		$open = I6_Returns::query( 'requested', 1 )['total'];
		$dot  = $open ? ' <span class="awaiting-mod">' . (int) $open . '</span>' : '';
		add_menu_page( 'Iron 6', 'Iron 6' . $dot, self::CAP, 'iron6', array( __CLASS__, 'render' ), 'dashicons-chart-bar', 55 );
		foreach ( self::screens() as $slug => $screen ) {
			add_submenu_page( 'iron6', $screen[0] . ' - Iron 6', $screen[0] . ( 'iron6-returns' === $slug ? $dot : '' ), $screen[2], $slug, array( __CLASS__, 'render' ) );
		}
	}

	/** Load the view for the current screen. */
	public static function render(): void {
		// phpcs:ignore WordPress.Security.NonceVerification -- Chooses from a fixed list.
		$slug   = sanitize_key( wp_unslash( $_GET['page'] ?? '' ) );
		$screen = self::screens()[ $slug ] ?? null;
		if ( ! $screen || ! current_user_can( $screen[2] ) ) {
			wp_die( esc_html__( 'You do not have access to this page.', 'iron6-core' ) );
		}
		echo '<div class="wrap i6-wrap"><h1>' . esc_html( $screen[0] ) . '</h1>';
		$notice = get_transient( 'i6_notice_' . get_current_user_id() );
		if ( $notice ) {
			delete_transient( 'i6_notice_' . get_current_user_id() );
			printf( '<div class="notice notice-%s"><p>%s</p></div>', esc_attr( $notice[0] ), esc_html( $notice[1] ) );
		}
		require I6_DIR . 'admin/' . $screen[1] . '.php';
		echo '</div>';
	}

	/**
	 * Styles and scripts on Iron 6 screens.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function assets( $hook ): void {
		if ( str_contains( $hook, 'iron6' ) ) {
			wp_enqueue_style( 'i6-admin', I6_URL . 'assets/css/admin.css', array(), I6_VERSION );
			wp_enqueue_script( 'i6-admin', I6_URL . 'assets/js/admin.js', array(), I6_VERSION, true );
			wp_localize_script(
				'i6-admin',
				'i6Admin',
				array(
					'ajax'     => admin_url( 'admin-ajax.php' ),
					'nonce'    => wp_create_nonce( 'i6_setup' ),
					'steps'    => array_keys( I6_Setup::store_steps() ),
					'products' => count( I6_Setup::catalogue() ),
				)
			);
		}
	}

	/** Point to the logo setting if it is ever cleared. */
	public static function logo_notice(): void {
		if ( ! get_theme_mod( 'custom_logo' ) && 'iron6' === get_template() && current_user_can( 'edit_theme_options' ) ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'The Iron 6 logo is not set. Run "Menus and logo" in Iron 6 > Settings and setup, or choose the complete logo in Appearance > Customize > Site Identity.', 'iron6-core' ) . '</p></div>';
		}
	}

	/**
	 * Check nonce and capability for a form.
	 *
	 * @param string $action Nonce action.
	 * @param string $cap    Capability.
	 */
	private static function guard( string $action, string $cap = self::CAP ): void {
		if ( ! current_user_can( $cap ) ) {
			wp_die( esc_html__( 'You do not have access to this action.', 'iron6-core' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
	}

	/**
	 * Return to a screen with a message.
	 *
	 * @param string $page    Page and query.
	 * @param string $message Message.
	 * @param string $type    success or error.
	 */
	private static function back( string $page, string $message, string $type = 'success' ): void {
		set_transient( 'i6_notice_' . get_current_user_id(), array( $type, $message ), 60 );
		wp_safe_redirect( admin_url( 'admin.php?page=' . $page ) );
		exit;
	}

	// phpcs:disable WordPress.Security.NonceVerification -- Every handler below calls guard() first.

	/** Stock adjustment. */
	public static function adjust_stock(): void {
		self::guard( 'i6_adjust_stock' );
		$sku    = sanitize_text_field( wp_unslash( $_POST['sku'] ?? '' ) );
		$reason = sanitize_key( wp_unslash( $_POST['reason'] ?? '' ) );
		$qty    = wp_unslash( $_POST['qty'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Must be numeric.
		if ( ! in_array( $reason, array( 'received', 'count', 'damaged', 'correction' ), true ) || ! is_numeric( $qty ) ) {
			self::back( 'iron6-inventory', __( 'Enter a quantity and choose a reason.', 'iron6-core' ), 'error' );
		}
		$result = I6_Inventory::adjust( $sku, sanitize_key( wp_unslash( $_POST['mode'] ?? '' ) ), (float) wc_stock_amount( $qty ), $reason, absint( $_POST['location'] ?? 0 ), sanitize_text_field( wp_unslash( $_POST['note'] ?? '' ) ) );
		if ( is_wp_error( $result ) ) {
			self::back( 'iron6-inventory', $result->get_error_message(), 'error' );
		}
		/* translators: 1: SKU, 2: quantity. */
		self::back( 'iron6-inventory', sprintf( __( '%1$s now has %2$s in stock.', 'iron6-core' ), $sku, $result ) );
	}

	/** New warehouse location. */
	public static function add_location(): void {
		global $wpdb;
		self::guard( 'i6_add_location' );
		$code = strtoupper( sanitize_key( wp_unslash( $_POST['code'] ?? '' ) ) );
		$name = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( ! $code || ! $name || $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE code = %s', i6_table( 'warehouse_locations' ), $code ) ) ) {
			self::back( 'iron6-inventory', __( 'Enter a name and a code that is not already used.', 'iron6-core' ), 'error' );
		}
		$wpdb->insert( i6_table( 'warehouse_locations' ), compact( 'code', 'name' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		self::back( 'iron6-inventory', __( 'Location added.', 'iron6-core' ) );
	}

	/** Return status change. */
	public static function return_status(): void {
		$id = absint( $_POST['id'] ?? 0 );
		self::guard( 'i6_return_' . $id );
		$result = I6_Returns::set_status( $id, sanitize_key( wp_unslash( $_POST['status'] ?? '' ) ), sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) ) );
		if ( is_wp_error( $result ) ) {
			self::back( 'iron6-returns&return=' . $id, $result->get_error_message(), 'error' );
		}
		self::back( 'iron6-returns&return=' . $id, __( 'Return updated and the customer has been emailed.', 'iron6-core' ) );
	}

	/** Save settings. */
	public static function save_settings(): void {
		self::guard( 'i6_settings', 'manage_options' );
		$in  = array_map( 'sanitize_text_field', array_filter( (array) wp_unslash( $_POST['i6'] ?? array() ), 'is_scalar' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$ga4 = strtoupper( trim( $in['ga4_id'] ?? '' ) );
		$new = array(
			'return_window'    => min( 365, max( 0, absint( $in['return_window'] ?? 30 ) ) ),
			'audit_days'       => min( 3650, max( 30, absint( $in['audit_days'] ?? 365 ) ) ),
			'ga4_id'           => preg_match( '/^G-[A-Z0-9]+$/', $ga4 ) ? $ga4 : '',
			// The stored secret is never printed; an empty field keeps it.
			'ga4_secret'       => ! empty( $in['ga4_secret'] ) ? $in['ga4_secret'] : i6_setting( 'ga4_secret' ),
			'size_guide_page'  => absint( $in['size_guide_page'] ?? 0 ),
			'delete_on_remove' => empty( $in['delete_on_remove'] ) ? 0 : 1,
		);
		foreach ( array( 'instagram', 'facebook', 'tiktok', 'youtube' ) as $key ) {
			$new[ $key ] = esc_url_raw( $in[ $key ] ?? '', array( 'https' ) );
		}
		update_option( 'i6_settings', $new );
		if ( $ga4 && ! $new['ga4_id'] ) {
			self::back( 'iron6-settings', __( 'Saved, except the measurement ID: it should look like G-XXXXXXXXXX.', 'iron6-core' ), 'error' );
		}
		self::back( 'iron6-settings', __( 'Settings saved.', 'iron6-core' ) );
	}

	// phpcs:enable

	/**
	 * CSV download link.
	 *
	 * @param string $what   Export.
	 * @param string $period Period.
	 */
	public static function export_link( string $what, string $period = '' ): void {
		$url = wp_nonce_url( admin_url( "admin-post.php?action=i6_export&what={$what}&period={$period}" ), 'i6_export' );
		echo '<a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Download CSV', 'iron6-core' ) . '</a>';
	}

	/** CSV exports. */
	public static function export(): void {
		global $wpdb;
		self::guard( 'i6_export' );
		$what = sanitize_key( wp_unslash( $_GET['what'] ?? '' ) );
		$date = current_datetime()->format( 'Y-m-d' );
		switch ( $what ) {
			case 'sales':
				$rows = array_map(
					static fn( $r ) => array( $r['date_start'], $r['subtotals']->orders_count, $r['subtotals']->num_items_sold, $r['subtotals']->gross_sales, $r['subtotals']->refunds, $r['subtotals']->net_revenue, $r['subtotals']->taxes, $r['subtotals']->shipping ),
					I6_Reporting::revenue( I6_Reporting::range( I6_Dashboard::period() ) )['intervals']
				);
				i6_stream_csv( "sales-{$date}.csv", array( 'Period start', 'Orders', 'Items', 'Gross sales', 'Refunds', 'Net sales', 'Tax', 'Shipping' ), $rows );
				break;
			case 'stock':
				$rows = array_map( static fn( $r ) => array( $r->sku, $r->name, (float) $r->stock_quantity, $r->low_at, $r->price ), I6_Inventory::stock()['rows'] );
				i6_stream_csv( "stock-{$date}.csv", array( 'SKU', 'Product', 'In stock', 'Low at', 'Price' ), $rows );
				break;
			case 'movements':
				$rows = array_map( static fn( $r ) => array( $r->created_at, $r->sku, (float) $r->qty_before, (float) $r->qty_change, (float) $r->qty_after, $r->reason, $r->order_id ? $r->order_id : '', $r->note ), I6_Stock_Movements::query( array( 'limit' => 50000 ) )['rows'] );
				i6_stream_csv( "stock-movements-{$date}.csv", array( 'Date (UTC)', 'SKU', 'Before', 'Change', 'After', 'Reason', 'Order', 'Note' ), $rows );
				break;
			case 'subscribers':
				I6_Audit::log( 'export', 'subscribers', 0, 'Newsletter list exported' );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT email, source, consent_text, consented_at, CONCAT( %s, token ) FROM %i WHERE status = %s ORDER BY id', home_url( '/?i6_unsubscribe=' ), i6_table( 'subscribers' ), 'subscribed' ), ARRAY_N );
				i6_stream_csv( "subscribers-{$date}.csv", array( 'Email', 'Source', 'Consent wording', 'Consent date (UTC)', 'Unsubscribe link' ), $rows );
				break;
		}
		wp_die( esc_html__( 'Unknown export.', 'iron6-core' ) );
	}

	/**
	 * Previous and next links.
	 *
	 * @param int $total Rows.
	 * @param int $per   Rows per page.
	 */
	public static function pager( int $total, int $per ): void {
		$pages = (int) ceil( $total / $per );
		if ( $pages > 1 ) {
			echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post(
				paginate_links(
					array(
						'base'    => add_query_arg( 'paged', '%#%' ),
						'format'  => '',
						'current' => self::paged(),
						'total'   => $pages,
					)
				)
			) . '</div></div>';
		}
	}

	/** Current page number. */
	public static function paged(): int {
		return max( 1, absint( $_GET['paged'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification
	}
}
