<?php
/**
 * Stock ledger. WooCommerce owns the quantity; this records every change to it.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stock movements.
 */
class I6_Stock_Movements {

	/**
	 * Quantities read just before a change, keyed by product ID.
	 *
	 * @var array<int,float>
	 */
	private static $before = array();

	/**
	 * Why stock is changing right now.
	 *
	 * @var array<string,mixed>
	 */
	private static $context = array();

	/** Hooks. */
	public static function init(): void {
		foreach ( array( 'product', 'variation' ) as $type ) {
			add_action( "woocommerce_{$type}_before_set_stock", array( __CLASS__, 'before' ) );
			add_action( "woocommerce_{$type}_set_stock", array( __CLASS__, 'after' ) );
		}
		// WooCommerce asks these filters immediately before it moves stock for an order.
		add_filter( 'woocommerce_can_reduce_order_stock', array( __CLASS__, 'order_sale' ), PHP_INT_MAX, 2 );
		add_filter( 'woocommerce_can_restore_order_stock', array( __CLASS__, 'order_restore' ), PHP_INT_MAX, 2 );
		add_filter( 'woocommerce_can_restock_refunded_items', array( __CLASS__, 'order_refund' ), PHP_INT_MAX, 2 );
		add_action( 'woocommerce_reduce_order_stock', array( __CLASS__, 'clear_context' ) );
		add_action( 'woocommerce_restore_order_stock', array( __CLASS__, 'clear_context' ) );
		add_action( 'woocommerce_refund_created', array( __CLASS__, 'clear_context' ) );
	}

	/**
	 * Reasons and their labels.
	 *
	 * @return array<string,string>
	 */
	public static function reasons(): array {
		return array(
			'order'      => __( 'Order', 'iron6-core' ),
			'cancelled'  => __( 'Order cancelled', 'iron6-core' ),
			'refund'     => __( 'Refund restock', 'iron6-core' ),
			'received'   => __( 'Stock received', 'iron6-core' ),
			'count'      => __( 'Stock count', 'iron6-core' ),
			'damaged'    => __( 'Damaged or lost', 'iron6-core' ),
			'correction' => __( 'Correction', 'iron6-core' ),
			'edit'       => __( 'Product edit or import', 'iron6-core' ),
		);
	}

	/**
	 * Set the reason for the changes that follow.
	 *
	 * @param string $reason Reason key.
	 * @param array  $extra  order_id, location_id, note.
	 */
	public static function set_context( string $reason, array $extra = array() ): void {
		self::$context = array( 'reason' => $reason ) + $extra;
	}

	/** Forget the reason. */
	public static function clear_context(): void {
		self::$context = array();
	}

	/**
	 * Order about to take stock.
	 *
	 * @param bool     $can   Allowed.
	 * @param WC_Order $order Order.
	 */
	public static function order_sale( $can, $order ) {
		if ( $can ) {
			self::set_context( 'order', array( 'order_id' => $order->get_id() ) );
		}
		return $can;
	}

	/**
	 * Order about to return stock.
	 *
	 * @param bool     $can   Allowed.
	 * @param WC_Order $order Order.
	 */
	public static function order_restore( $can, $order ) {
		if ( $can ) {
			self::set_context( 'cancelled', array( 'order_id' => $order->get_id() ) );
		}
		return $can;
	}

	/**
	 * Refund about to restock.
	 *
	 * @param bool     $can   Allowed.
	 * @param WC_Order $order Order.
	 */
	public static function order_refund( $can, $order ) {
		if ( $can ) {
			self::set_context( 'refund', array( 'order_id' => $order->get_id() ) );
		}
		return $can;
	}

	/**
	 * Remember the stored quantity. The object may already carry the new one, so read the saved value.
	 *
	 * @param WC_Product $product Product.
	 */
	public static function before( $product ): void {
		self::$before[ $product->get_id() ] = (float) get_post_meta( $product->get_id(), '_stock', true );
	}

	/**
	 * Record the movement.
	 *
	 * @param WC_Product $product Product.
	 */
	public static function after( $product ): void {
		global $wpdb;
		$id     = $product->get_id();
		$before = self::$before[ $id ] ?? 0.0;
		$after  = (float) $product->get_stock_quantity();
		unset( self::$before[ $id ] );
		if ( abs( $after - $before ) < 0.0005 ) {
			return;
		}
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			i6_table( 'stock_movements' ),
			array(
				'product_id'  => $id,
				'sku'         => (string) $product->get_sku(),
				'qty_before'  => $before,
				'qty_change'  => $after - $before,
				'qty_after'   => $after,
				'reason'      => self::$context['reason'] ?? 'edit',
				'order_id'    => (int) ( self::$context['order_id'] ?? 0 ),
				'location_id' => (int) ( self::$context['location_id'] ?? 0 ),
				'note'        => mb_substr( (string) ( self::$context['note'] ?? '' ), 0, 255 ),
				'user_id'     => get_current_user_id(),
				'created_at'  => current_time( 'mysql', true ),
			)
		);
	}

	/**
	 * Read the ledger, newest first.
	 *
	 * @param array $args sku, reason, limit, offset.
	 * @return array{rows:array,total:int}
	 */
	public static function query( array $args = array() ): array {
		global $wpdb;
		$where  = '1=1';
		$params = array( i6_table( 'stock_movements' ) );
		if ( ! empty( $args['sku'] ) ) {
			$where   .= ' AND sku LIKE %s';
			$params[] = $wpdb->esc_like( $args['sku'] ) . '%';
		}
		if ( ! empty( $args['reason'] ) ) {
			$where   .= ' AND reason = %s';
			$params[] = $args['reason'];
		}
		// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.DirectDatabaseQuery -- $where only holds placeholders.
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE {$where}", $params ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE {$where} ORDER BY id DESC LIMIT %d OFFSET %d", array_merge( $params, array( (int) ( $args['limit'] ?? 50 ), (int) ( $args['offset'] ?? 0 ) ) ) ) );
		// phpcs:enable
		return compact( 'rows', 'total' );
	}
}
