<?php
/**
 * Tables, capabilities and scheduled jobs.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Installer.
 */
class I6_Install {

	const DB_VERSION = '1';

	/** Activation. */
	public static function activate(): void {
		self::create_tables();
		if ( ! wp_next_scheduled( 'i6_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'i6_daily' );
		}
	}

	/** Deactivation keeps all data. */
	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'i6_daily' );
	}

	/** Re-run the schema when the plugin files are newer than the database. */
	public static function maybe_upgrade(): void {
		if ( get_option( 'i6_db_version' ) !== self::DB_VERSION ) {
			self::activate();
		}
	}

	/** Create or update the custom tables. */
	public static function create_tables(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$collate = $wpdb->get_charset_collate();
		$loc     = i6_table( 'warehouse_locations' );

		dbDelta(
			"CREATE TABLE {$loc} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  code varchar(32) NOT NULL,
  name varchar(190) NOT NULL,
  is_active tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY  (id),
  UNIQUE KEY code (code)
) $collate;"
		);

		$table = i6_table( 'stock_movements' );
		dbDelta(
			"CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  product_id bigint(20) unsigned NOT NULL,
  sku varchar(100) NOT NULL DEFAULT '',
  qty_before decimal(12,3) NOT NULL DEFAULT 0,
  qty_change decimal(12,3) NOT NULL DEFAULT 0,
  qty_after decimal(12,3) NOT NULL DEFAULT 0,
  reason varchar(32) NOT NULL,
  order_id bigint(20) unsigned NOT NULL DEFAULT 0,
  location_id bigint(20) unsigned NOT NULL DEFAULT 0,
  note varchar(255) NOT NULL DEFAULT '',
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY product_id (product_id,id),
  KEY created_at (created_at),
  KEY order_id (order_id)
) $collate;"
		);

		$table = i6_table( 'returns' );
		dbDelta(
			"CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  order_id bigint(20) unsigned NOT NULL,
  customer_id bigint(20) unsigned NOT NULL DEFAULT 0,
  status varchar(20) NOT NULL DEFAULT 'requested',
  resolution varchar(20) NOT NULL DEFAULT 'refund',
  reason varchar(40) NOT NULL DEFAULT '',
  customer_note text NOT NULL,
  admin_note text NOT NULL,
  items longtext NOT NULL,
  tracking_number varchar(100) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY order_id (order_id),
  KEY status (status)
) $collate;"
		);

		$table = i6_table( 'audit_logs' );
		dbDelta(
			"CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  action varchar(60) NOT NULL,
  object_type varchar(40) NOT NULL DEFAULT '',
  object_id bigint(20) unsigned NOT NULL DEFAULT 0,
  summary varchar(500) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY created_at (created_at),
  KEY action (action)
) $collate;"
		);

		$table = i6_table( 'subscribers' );
		dbDelta(
			"CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  email varchar(190) NOT NULL,
  status varchar(20) NOT NULL DEFAULT 'pending',
  source varchar(40) NOT NULL DEFAULT '',
  consent_text varchar(500) NOT NULL DEFAULT '',
  token varchar(64) NOT NULL,
  consented_at datetime DEFAULT NULL,
  unsubscribed_at datetime DEFAULT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY email (email),
  KEY status (status)
) $collate;"
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
		if ( ! $wpdb->get_var( "SELECT COUNT(*) FROM {$loc}" ) ) {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$loc,
				array(
					'code' => 'MAIN',
					'name' => 'Main warehouse',
				)
			);
		}
		update_option( 'i6_db_version', self::DB_VERSION );
	}
}
