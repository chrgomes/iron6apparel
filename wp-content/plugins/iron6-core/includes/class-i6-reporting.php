<?php
/**
 * Reports. Figures come from WooCommerce Analytics so they always match the native reports.
 *
 * Gross sales: product sales before discounts and refunds, excluding tax and shipping.
 * Net sales:   gross sales less discounts and refunds.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Admin\API\Reports\GenericQuery;
use Automattic\WooCommerce\Admin\API\Reports\Revenue\Query as RevenueQuery;

/**
 * Reporting.
 */
class I6_Reporting {

	/** Selectable periods. */
	public static function periods(): array {
		return array(
			'today' => __( 'Today', 'iron6-core' ),
			'7d'    => __( 'Last 7 days', 'iron6-core' ),
			'30d'   => __( 'Last 30 days', 'iron6-core' ),
			'12w'   => __( 'Last 12 weeks', 'iron6-core' ),
			'12m'   => __( 'Last 12 months', 'iron6-core' ),
			'5y'    => __( 'Last 5 years', 'iron6-core' ),
		);
	}

	/**
	 * Start, end and chart interval for a period, in store time.
	 *
	 * @param string $period Period key.
	 * @return array{after:string,before:string,interval:string}
	 */
	public static function range( string $period ): array {
		$now  = current_datetime();
		$map  = array(
			'today' => array( 'today', 'hour' ),
			'7d'    => array( '-6 days', 'day' ),
			'30d'   => array( '-29 days', 'day' ),
			'12w'   => array( '-11 weeks', 'week' ),
			'12m'   => array( 'first day of -11 months', 'month' ),
			'5y'    => array( ( (int) $now->format( 'Y' ) - 4 ) . '-01-01', 'year' ),
		);
		$spec = $map[ $period ] ?? $map['30d'];
		return array(
			'after'    => $now->modify( $spec[0] )->setTime( 0, 0 )->format( 'Y-m-d H:i:s' ),
			'before'   => $now->setTime( 23, 59, 59 )->format( 'Y-m-d H:i:s' ),
			'interval' => $spec[1],
		);
	}

	/**
	 * Totals and chart intervals, oldest first.
	 *
	 * @param array $range Range.
	 * @return array{totals:object,intervals:array}
	 */
	public static function revenue( array $range ): array {
		$query = new RevenueQuery(
			$range + array(
				'per_page' => 100,
				'order'    => 'ASC',
			)
		);
		$data  = $query->get_data();
		return array(
			'totals'    => (object) $data->totals,
			'intervals' => (array) $data->intervals,
		);
	}

	/**
	 * Headline figures.
	 *
	 * @param array $range Range.
	 */
	public static function kpis( array $range ): array {
		$totals = self::revenue( $range )['totals'];
		$orders = (int) $totals->orders_count;
		return array(
			'gross'     => (float) $totals->gross_sales,
			'net'       => (float) $totals->net_revenue,
			'orders'    => $orders,
			'aov'       => $orders ? (float) $totals->net_revenue / $orders : 0.0,
			'items'     => (int) $totals->num_items_sold,
			'refunds'   => abs( (float) $totals->refunds ),
			'low_stock' => I6_Inventory::stock(
				array(
					'filter' => 'low',
					'limit'  => 1,
				)
			)['total'],
			'repeat'    => self::repeat_customers( $range ),
		);
	}

	/**
	 * Customers who ordered in the period and had ordered before.
	 *
	 * @param array $range Range.
	 */
	public static function repeat_customers( array $range ): int {
		global $wpdb;
		$excluded = array_map( static fn( $s ) => 'wc-' . $s, array_merge( array( 'auto-draft', 'trash' ), (array) get_option( 'woocommerce_excluded_report_order_statuses', array( 'pending', 'failed', 'cancelled' ) ) ) );
		$marks    = implode( ',', array_fill( 0, count( $excluded ), '%s' ) );
		// phpcs:ignore WordPress.DB.PreparedSQL, WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.DirectDatabaseQuery -- $marks only holds placeholders.
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT customer_id) FROM {$wpdb->prefix}wc_order_stats WHERE parent_id = 0 AND returning_customer = 1 AND date_created BETWEEN %s AND %s AND status NOT IN ({$marks})", array_merge( array( $range['after'], $range['before'] ), $excluded ) ) );
	}

	/**
	 * Best sellers.
	 *
	 * @param array $range Range.
	 * @param int   $limit Rows.
	 */
	public static function products( array $range, int $limit = 10 ): array {
		$data = ( new GenericQuery(
			array(
				'after'         => $range['after'],
				'before'        => $range['before'],
				'orderby'       => 'items_sold',
				'order'         => 'desc',
				'per_page'      => $limit,
				'extended_info' => true,
			),
			'products'
		) )->get_data();
		return array_map(
			static fn( $row ) => array(
				'id'    => (int) $row['product_id'],
				'name'  => $row['extended_info']['name'] ?? '#' . $row['product_id'],
				'sku'   => $row['extended_info']['sku'] ?? '',
				'items' => (int) $row['items_sold'],
				'net'   => (float) $row['net_revenue'],
			),
			(array) $data->data
		);
	}

	/**
	 * Sales by category, with each collection (Men, Women, Accessories) flagged as top level.
	 *
	 * @param array $range Range.
	 */
	public static function categories( array $range ): array {
		$data = ( new GenericQuery(
			array(
				'after'    => $range['after'],
				'before'   => $range['before'],
				'orderby'  => 'net_revenue',
				'order'    => 'desc',
				'per_page' => 100,
			),
			'categories'
		) )->get_data();
		$out  = array();
		foreach ( (array) $data->data as $row ) {
			$term = get_term( (int) $row['category_id'], 'product_cat' );
			if ( $term instanceof WP_Term ) {
				$parent = $term->parent ? get_term( $term->parent, 'product_cat' ) : null;
				$out[]  = array(
					'name'  => ( $parent instanceof WP_Term ? $parent->name . ' / ' : '' ) . $term->name,
					'top'   => ! $term->parent,
					'items' => (int) $row['items_sold'],
					'net'   => (float) $row['net_revenue'],
				);
			}
		}
		return $out;
	}

	/**
	 * Customers with order count and lifetime spend.
	 *
	 * @param int    $page   Page.
	 * @param string $search Name or email.
	 * @return array{rows:array,total:int}
	 */
	public static function customers( int $page = 1, string $search = '' ): array {
		$args = array(
			'page'         => $page,
			'per_page'     => 25,
			'orderby'      => 'total_spend',
			'order'        => 'desc',
			'order_after'  => null,
			'order_before' => null,
		);
		if ( $search ) {
			$args['search']   = $search;
			$args['searchby'] = str_contains( $search, '@' ) ? 'email' : 'name';
		}
		$data = ( new GenericQuery( $args, 'customers' ) )->get_data();
		return array(
			'rows'  => (array) $data->data,
			'total' => (int) $data->total,
		);
	}
}
