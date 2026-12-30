<?php
/**
 * Audit log of administrative actions.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Audit log.
 */
class I6_Audit {

	/** Options worth recording when they change. Values are never logged, because some hold secrets. */
	const WATCHED = '/^(woocommerce_|i6_settings$|users_can_register$|default_role$|admin_email$|siteurl$|home$)/';

	/** Hooks. */
	public static function init(): void {
		add_action( 'i6_daily', array( __CLASS__, 'prune' ) );
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'order_status' ), 10, 3 );
		add_action( 'woocommerce_refund_created', array( __CLASS__, 'refund' ), 10, 2 );
		add_action( 'set_user_role', array( __CLASS__, 'role' ), 10, 3 );
		add_action( 'updated_option', array( __CLASS__, 'option' ) );
		add_action( 'activated_plugin', array( __CLASS__, 'plugin_on' ) );
		add_action( 'deactivated_plugin', array( __CLASS__, 'plugin_off' ) );
		add_action( 'wp_login', array( __CLASS__, 'login' ), 10, 2 );
	}

	/**
	 * Write an entry.
	 *
	 * @param string $action      Machine name.
	 * @param string $object_type Object type.
	 * @param int    $object_id   Object ID.
	 * @param string $summary     Readable summary.
	 */
	public static function log( string $action, string $object_type, int $object_id, string $summary ): void {
		global $wpdb;
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			i6_table( 'audit_logs' ),
			array(
				'user_id'     => get_current_user_id(),
				'action'      => $action,
				'object_type' => $object_type,
				'object_id'   => $object_id,
				'summary'     => mb_substr( $summary, 0, 500 ),
				'created_at'  => current_time( 'mysql', true ),
			)
		);
	}

	/**
	 * Order status change.
	 *
	 * @param int    $order_id Order.
	 * @param string $from     Old status.
	 * @param string $to       New status.
	 */
	public static function order_status( $order_id, $from, $to ): void {
		self::log( 'order_status', 'order', (int) $order_id, "Order #{$order_id}: {$from} to {$to}" );
	}

	/**
	 * Refund created.
	 *
	 * @param int   $refund_id Refund.
	 * @param array $args      Refund arguments.
	 */
	public static function refund( $refund_id, $args ): void {
		$order_id = (int) ( $args['order_id'] ?? 0 );
		self::log( 'refund', 'order', $order_id, "Refund #{$refund_id} of {$args['amount']} on order #{$order_id}" );
	}

	/**
	 * Role change.
	 *
	 * @param int      $user_id   User.
	 * @param string   $role      New role.
	 * @param string[] $old_roles Old roles.
	 */
	public static function role( $user_id, $role, $old_roles ): void {
		if ( $old_roles && array( $role ) !== array_values( $old_roles ) ) {
			self::log( 'user_role', 'user', (int) $user_id, "User #{$user_id}: " . implode( ',', $old_roles ) . " to {$role}" );
		}
	}

	/**
	 * Settings change made by a signed-in user.
	 *
	 * @param string $name Option name.
	 */
	public static function option( $name ): void {
		if ( is_admin() && current_user_can( 'manage_woocommerce' ) && preg_match( self::WATCHED, $name ) && ! preg_match( '/transient|_version|_notice|_db_|queue|cache|admin_.*(last|install)/', $name ) ) {
			self::log( 'setting', 'option', 0, "Setting changed: {$name}" );
		}
	}

	/**
	 * Plugin activated.
	 *
	 * @param string $plugin Plugin file.
	 */
	public static function plugin_on( $plugin ): void {
		self::log( 'plugin', 'plugin', 0, "Activated {$plugin}" );
	}

	/**
	 * Plugin deactivated.
	 *
	 * @param string $plugin Plugin file.
	 */
	public static function plugin_off( $plugin ): void {
		self::log( 'plugin', 'plugin', 0, "Deactivated {$plugin}" );
	}

	/**
	 * Staff sign-in. Customer sign-ins are not recorded.
	 *
	 * @param string  $login Login.
	 * @param WP_User $user  User.
	 */
	public static function login( $login, $user ): void {
		if ( user_can( $user, 'edit_posts' ) ) {
			self::log( 'login', 'user', (int) $user->ID, "Staff sign-in: {$login}" );
		}
	}

	/** Remove entries past the retention period. */
	public static function prune(): void {
		global $wpdb;
		$days = max( 30, (int) i6_setting( 'audit_days' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE created_at < %s', i6_table( 'audit_logs' ), gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) );
	}
}
