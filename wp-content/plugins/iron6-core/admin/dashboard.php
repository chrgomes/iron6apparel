<?php
/**
 * Dashboard screen.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

$i6_period = I6_Dashboard::period();
$i6_range  = I6_Reporting::range( $i6_period );
$i6_kpis   = I6_Reporting::kpis( $i6_range );
$i6_money  = static fn( $v ) => wp_kses_post( wc_price( $v ) );

I6_Dashboard::period_nav( 'iron6', $i6_period );
$i6_cards = array(
	array( __( 'Gross sales', 'iron6-core' ), $i6_money( $i6_kpis['gross'] ), __( 'Before discounts and refunds, excluding tax and shipping', 'iron6-core' ) ),
	array( __( 'Net sales', 'iron6-core' ), $i6_money( $i6_kpis['net'] ), __( 'After discounts and refunds', 'iron6-core' ) ),
	array( __( 'Orders', 'iron6-core' ), number_format_i18n( $i6_kpis['orders'] ), '' ),
	array( __( 'Average order', 'iron6-core' ), $i6_money( $i6_kpis['aov'] ), __( 'Net sales per order', 'iron6-core' ) ),
	array( __( 'Products sold', 'iron6-core' ), number_format_i18n( $i6_kpis['items'] ), '' ),
	array( __( 'Refunds', 'iron6-core' ), $i6_money( $i6_kpis['refunds'] ), __( 'Money returned, including tax and shipping', 'iron6-core' ) ),
	array( __( 'Repeat customers', 'iron6-core' ), number_format_i18n( $i6_kpis['repeat'] ), __( 'Ordered in this period and before', 'iron6-core' ) ),
	array( __( 'Low-stock items', 'iron6-core' ), number_format_i18n( $i6_kpis['low_stock'] ), __( 'Right now', 'iron6-core' ) ),
);
?>
<div class="i6-kpis">
	<?php foreach ( $i6_cards as $i6_card ) : ?>
		<div class="i6-kpi"><h2><?php echo esc_html( $i6_card[0] ); ?></h2><p class="i6-kpi__value"><?php echo wp_kses_post( $i6_card[1] ); ?></p><p class="i6-kpi__note"><?php echo esc_html( $i6_card[2] ); ?></p></div>
	<?php endforeach; ?>
</div>

<section class="i6-panel">
	<h2><?php esc_html_e( 'Net sales', 'iron6-core' ); ?></h2>
	<?php I6_Dashboard::chart( I6_Reporting::revenue( $i6_range )['intervals'], $i6_range['interval'] ); ?>
</section>

<section class="i6-panel">
	<div class="i6-panel__head"><h2><?php esc_html_e( 'Recent orders', 'iron6-core' ); ?></h2><a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-orders' ) ); ?>"><?php esc_html_e( 'All orders', 'iron6-core' ); ?></a></div>
	<?php
	$i6_orders = wc_get_orders(
		array(
			'limit'  => 10,
			'type'   => 'shop_order',
			'status' => array_keys( wc_get_order_statuses() ),
		)
	);
	if ( ! $i6_orders ) :
		?>
		<p class="i6-empty"><?php esc_html_e( 'No orders yet.', 'iron6-core' ); ?></p>
	<?php else : ?>
	<div class="i6-scroll"><table class="widefat striped">
		<thead><tr><th><?php esc_html_e( 'Order', 'iron6-core' ); ?></th><th><?php esc_html_e( 'Customer', 'iron6-core' ); ?></th><th><?php esc_html_e( 'Status', 'iron6-core' ); ?></th><th><?php esc_html_e( 'Payment', 'iron6-core' ); ?></th><th><?php esc_html_e( 'Shipping', 'iron6-core' ); ?></th><th class="num"><?php esc_html_e( 'Refunded', 'iron6-core' ); ?></th><th class="num"><?php esc_html_e( 'Total', 'iron6-core' ); ?></th></tr></thead>
		<tbody>
		<?php foreach ( $i6_orders as $i6_order ) : ?>
			<tr>
				<td><a href="<?php echo esc_url( $i6_order->get_edit_order_url() ); ?>">#<?php echo esc_html( $i6_order->get_order_number() ); ?></a></td>
				<td><?php echo esc_html( trim( $i6_order->get_formatted_billing_full_name() ) ); ?></td>
				<td><?php echo esc_html( wc_get_order_status_name( $i6_order->get_status() ) ); ?></td>
				<td><?php echo esc_html( $i6_order->get_date_paid() ? __( 'Paid', 'iron6-core' ) : __( 'Not paid', 'iron6-core' ) ); ?><?php echo $i6_order->get_payment_method_title() ? esc_html( ', ' . $i6_order->get_payment_method_title() ) : ''; ?></td>
				<td><?php echo esc_html( I6_Dashboard::shipping_status( $i6_order ) ); ?></td>
				<td class="num"><?php echo $i6_order->get_total_refunded() ? wp_kses_post( wc_price( $i6_order->get_total_refunded() ) ) : ''; ?></td>
				<td class="num"><?php echo wp_kses_post( wc_price( $i6_order->get_total() ) ); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table></div>
	<?php endif; ?>
</section>

<div class="i6-cols">
	<section class="i6-panel">
		<div class="i6-panel__head"><h2><?php esc_html_e( 'Best sellers', 'iron6-core' ); ?></h2><a href="<?php echo esc_url( admin_url( 'admin.php?page=iron6-reports' ) ); ?>"><?php esc_html_e( 'Reports', 'iron6-core' ); ?></a></div>
		<?php $i6_best = I6_Reporting::products( $i6_range, 5 ); ?>
		<?php if ( ! $i6_best ) : ?>
			<p class="i6-empty"><?php esc_html_e( 'No sales in this period.', 'iron6-core' ); ?></p>
		<?php else : ?>
		<table class="widefat striped"><tbody>
			<?php foreach ( $i6_best as $i6_row ) : ?>
				<tr><td><?php echo esc_html( $i6_row['name'] ); ?></td><td class="num"><?php echo esc_html( $i6_row['items'] ); ?></td><td class="num"><?php echo wp_kses_post( wc_price( $i6_row['net'] ) ); ?></td></tr>
			<?php endforeach; ?>
		</tbody></table>
		<?php endif; ?>
	</section>
	<section class="i6-panel">
		<div class="i6-panel__head"><h2><?php esc_html_e( 'Low stock', 'iron6-core' ); ?></h2><a href="<?php echo esc_url( admin_url( 'admin.php?page=iron6-inventory&filter=low' ) ); ?>"><?php esc_html_e( 'Inventory', 'iron6-core' ); ?></a></div>
		<?php
		$i6_low = I6_Inventory::stock(
			array(
				'filter' => 'low',
				'limit'  => 5,
			)
		)['rows'];
		?>
		<?php if ( ! $i6_low ) : ?>
			<p class="i6-empty"><?php esc_html_e( 'Nothing is running low.', 'iron6-core' ); ?></p>
		<?php else : ?>
		<table class="widefat striped"><tbody>
			<?php foreach ( $i6_low as $i6_row ) : ?>
				<tr><td><code><?php echo esc_html( $i6_row->sku ); ?></code></td><td><?php echo esc_html( $i6_row->name ); ?></td><td class="num"><?php echo esc_html( (float) $i6_row->stock_quantity ); ?></td></tr>
			<?php endforeach; ?>
		</tbody></table>
		<?php endif; ?>
	</section>
</div>
