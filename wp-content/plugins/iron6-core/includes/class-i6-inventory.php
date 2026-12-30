<?php
/**
 * Inventory queries and manual adjustments.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Inventory.
 */
class I6_Inventory {

	/**
	 * Stock-managed items with their effective low-stock threshold.
	 *
	 * @param array $args filter (all|low|out), search, limit (0 = all), offset.
	 * @return array{rows:array,total:int}
	 */
	public static function stock( array $args = array() ): array {
		global $wpdb;
		$default = (int) get_option( 'woocommerce_notify_low_stock_amount', 2 );
		// A variation inherits its parent's threshold, then the store default, as in WooCommerce.
		$low  = "COALESCE( NULLIF(l.meta_value,''), NULLIF(pl.meta_value,''), {$default} )";
		$from = "FROM {$wpdb->prefix}wc_product_meta_lookup m
			JOIN {$wpdb->posts} p ON p.ID = m.product_id AND p.post_status IN ('publish','private') AND p.post_type IN ('product','product_variation')
			LEFT JOIN {$wpdb->posts} parent ON parent.ID = p.post_parent
			LEFT JOIN {$wpdb->postmeta} l ON l.post_id = p.ID AND l.meta_key = '_low_stock_amount'
			LEFT JOIN {$wpdb->postmeta} pl ON pl.post_id = p.post_parent AND pl.meta_key = '_low_stock_amount'
			WHERE m.stock_quantity IS NOT NULL AND ( p.post_type = 'product' OR parent.post_status IN ('publish','private') )";

		$filter = $args['filter'] ?? 'all';
		if ( 'low' === $filter ) {
			$from .= " AND m.stock_quantity > 0 AND m.stock_quantity <= {$low}";
		} elseif ( 'out' === $filter ) {
			$from .= ' AND m.stock_quantity <= 0';
		}
		$params = array();
		if ( ! empty( $args['search'] ) ) {
			$from    .= ' AND ( m.sku LIKE %s OR p.post_title LIKE %s )';
			$like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$params[] = $like;
			$params[] = $like;
		}
		$limit = '';
		if ( ! empty( $args['limit'] ) ) {
			$limit = $wpdb->prepare( ' LIMIT %d OFFSET %d', (int) $args['limit'], (int) ( $args['offset'] ?? 0 ) );
		}
		// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.DirectDatabaseQuery -- Only core table names, an integer and placeholders are interpolated.
		$count = "SELECT COUNT(*) {$from}";
		$list  = "SELECT m.product_id, m.sku, m.stock_quantity, m.stock_status, m.min_price AS price, p.post_title AS name, {$low} + 0 AS low_at {$from} ORDER BY m.stock_quantity ASC, m.sku ASC {$limit}";
		$total = (int) $wpdb->get_var( $params ? $wpdb->prepare( $count, $params ) : $count );
		$rows  = $wpdb->get_results( $params ? $wpdb->prepare( $list, $params ) : $list );
		// phpcs:enable
		return compact( 'rows', 'total' );
	}

	/** Units on hand and their retail value. */
	public static function totals(): object {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_row( "SELECT COALESCE(SUM(GREATEST(m.stock_quantity,0)),0) AS units, COALESCE(SUM(GREATEST(m.stock_quantity,0) * m.min_price),0) AS value FROM {$wpdb->prefix}wc_product_meta_lookup m JOIN {$wpdb->posts} p ON p.ID = m.product_id AND p.post_status IN ('publish','private') AND p.post_type IN ('product','product_variation')" );
	}

	/**
	 * Adjust stock through WooCommerce so notifications and caches stay correct.
	 *
	 * @param string $sku         SKU.
	 * @param string $mode        add, remove or set.
	 * @param float  $qty         Quantity, zero or more.
	 * @param string $reason      Reason key.
	 * @param int    $location_id Location.
	 * @param string $note        Note.
	 * @return float|WP_Error New quantity.
	 */
	public static function adjust( string $sku, string $mode, float $qty, string $reason, int $location_id = 0, string $note = '' ) {
		$product = wc_get_product( wc_get_product_id_by_sku( $sku ) );
		if ( ! $product ) {
			return new WP_Error( 'i6_sku', __( 'No product has that SKU.', 'iron6-core' ) );
		}
		if ( ! $product->managing_stock() || $product->get_stock_managed_by_id() !== $product->get_id() ) {
			return new WP_Error( 'i6_unmanaged', __( 'Stock is not tracked on that SKU. Use the SKU of a size and colour.', 'iron6-core' ) );
		}
		if ( $qty < 0 || ( 'set' !== $mode && ! $qty ) ) {
			return new WP_Error( 'i6_qty', __( 'Enter a quantity above zero.', 'iron6-core' ) );
		}
		$ops = array(
			'add'    => 'increase',
			'remove' => 'decrease',
			'set'    => 'set',
		);
		if ( ! isset( $ops[ $mode ] ) ) {
			return new WP_Error( 'i6_mode', __( 'Choose add, remove or set.', 'iron6-core' ) );
		}
		I6_Stock_Movements::set_context( $reason, compact( 'location_id', 'note' ) );
		$new = wc_update_product_stock( $product, $qty, $ops[ $mode ] );
		I6_Stock_Movements::clear_context();
		I6_Audit::log( 'stock_adjust', 'product', $product->get_id(), "{$sku}: {$mode} {$qty}, now {$new} ({$reason})" );
		return (float) $new;
	}

	/** Warehouse locations. */
	public static function locations(): array {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY code', i6_table( 'warehouse_locations' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}
