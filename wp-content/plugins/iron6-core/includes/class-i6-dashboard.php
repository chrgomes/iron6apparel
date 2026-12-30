<?php
/**
 * Data and chart helpers for the management dashboard.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Dashboard.
 */
class I6_Dashboard {

	/**
	 * Selected period from the query string.
	 */
	public static function period(): string {
		// phpcs:ignore WordPress.Security.NonceVerification -- Read-only view filter.
		$period = sanitize_key( wp_unslash( $_GET['period'] ?? '30d' ) );
		return isset( I6_Reporting::periods()[ $period ] ) ? $period : '30d';
	}

	/**
	 * Period links.
	 *
	 * @param string $page    Admin page slug.
	 * @param string $current Selected period.
	 */
	public static function period_nav( string $page, string $current ): void {
		echo '<nav class="i6-periods" aria-label="' . esc_attr__( 'Period', 'iron6-core' ) . '">';
		foreach ( I6_Reporting::periods() as $key => $label ) {
			printf( '<a href="%s"%s>%s</a>', esc_url( admin_url( "admin.php?page={$page}&period={$key}" ) ), $key === $current ? ' aria-current="page"' : '', esc_html( $label ) );
		}
		echo '</nav>';
	}

	/**
	 * Net sales columns with a tooltip per column and a table behind a toggle.
	 *
	 * @param array  $intervals Analytics intervals, oldest first.
	 * @param string $interval  hour, day, week, month or year.
	 */
	public static function chart( array $intervals, string $interval ): void {
		$formats = array(
			'hour'  => 'g a',
			'day'   => 'M j',
			'week'  => 'M j',
			'month' => 'M Y',
			'year'  => 'Y',
		);
		$points  = array();
		foreach ( $intervals as $row ) {
			$sub      = (object) $row['subtotals'];
			$points[] = array(
				'label'  => wp_date( $formats[ $interval ], strtotime( $row['date_start'] . ' UTC' ), new DateTimeZone( 'UTC' ) ),
				'net'    => (float) $sub->net_revenue,
				'orders' => (int) $sub->orders_count,
			);
		}
		$max = $points ? max( array_column( $points, 'net' ) ) : 0;
		if ( $max <= 0 ) {
			echo '<p class="i6-empty">' . esc_html__( 'No sales in this period.', 'iron6-core' ) . '</p>';
			return;
		}
		$mag   = 10 ** floor( log10( $max ) );
		$top   = $mag;
		foreach ( array( 1, 2, 2.5, 5, 10 ) as $step ) {
			if ( $step * $mag >= $max ) {
				$top = $step * $mag;
				break;
			}
		}
		$every = (int) ceil( count( $points ) / 8 );
		echo '<div class="i6-chart" role="img" aria-label="' . esc_attr__( 'Net sales over time. The figures are in the table below.', 'iron6-core' ) . '">';
		echo '<div class="i6-chart__plot">';
		foreach ( array( 1, 0.5, 0 ) as $line ) {
			printf( '<div class="i6-chart__line" style="bottom:%s%%"><span>%s</span></div>', esc_attr( (string) ( $line * 100 ) ), wp_kses_post( wc_price( $top * $line, array( 'decimals' => 0 ) ) ) );
		}
		echo '<div class="i6-chart__bars">';
		foreach ( $points as $p ) {
			printf(
				'<div class="i6-chart__col" tabindex="0"><div class="i6-chart__bar" style="height:%s%%"></div><div class="i6-chart__tip"><strong>%s</strong> %s<br>%s</div></div>',
				esc_attr( (string) round( max( 0, $p['net'] ) / $top * 100, 2 ) ),
				wp_kses_post( wc_price( $p['net'] ) ),
				esc_html( $p['label'] ),
				/* translators: %d: number of orders. */
				esc_html( sprintf( _n( '%d order', '%d orders', $p['orders'], 'iron6-core' ), $p['orders'] ) )
			);
		}
		echo '</div></div><div class="i6-chart__labels">';
		foreach ( $points as $i => $p ) {
			echo '<span>' . ( 0 === $i % $every ? esc_html( $p['label'] ) : '' ) . '</span>';
		}
		echo '</div></div><details class="i6-chart-table"><summary>' . esc_html__( 'Show as table', 'iron6-core' ) . '</summary><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Period', 'iron6-core' ) . '</th><th class="num">' . esc_html__( 'Orders', 'iron6-core' ) . '</th><th class="num">' . esc_html__( 'Net sales', 'iron6-core' ) . '</th></tr></thead><tbody>';
		foreach ( $points as $p ) {
			printf( '<tr><td>%s</td><td class="num">%d</td><td class="num">%s</td></tr>', esc_html( $p['label'] ), (int) $p['orders'], wp_kses_post( wc_price( $p['net'] ) ) );
		}
		echo '</tbody></table></details>';
	}

	/**
	 * Shipping status from WooCommerce fulfilments.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function shipping_status( WC_Order $order ): string {
		$labels = array(
			'fulfilled'           => __( 'Shipped', 'iron6-core' ),
			'partially_fulfilled' => __( 'Partly shipped', 'iron6-core' ),
			'unfulfilled'         => __( 'Not shipped', 'iron6-core' ),
			'no_fulfillments'     => __( 'Not shipped', 'iron6-core' ),
		);
		$status = $order->get_meta( '_fulfillment_status' );
		return $labels[ $status ? $status : 'no_fulfillments' ] ?? $status;
	}
}
