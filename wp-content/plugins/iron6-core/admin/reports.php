<?php
/**
 * Reports screen.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

$i6_period     = I6_Dashboard::period();
$i6_range      = I6_Reporting::range( $i6_period );
$i6_revenue    = I6_Reporting::revenue( $i6_range );
$i6_categories = I6_Reporting::categories( $i6_range );

I6_Dashboard::period_nav( 'iron6-reports', $i6_period );
?>
<section class="i6-panel">
	<div class="i6-panel__head"><h2><?php esc_html_e( 'Net sales', 'iron6-core' ); ?></h2><?php I6_Admin::export_link( 'sales', $i6_period ); ?></div>
	<?php I6_Dashboard::chart( $i6_revenue['intervals'], $i6_range['interval'] ); ?>
</section>
<?php
/**
 * Print a report table.
 *
 * @param string $title Title.
 * @param string $first First column heading.
 * @param array  $rows  Rows with name, items and net.
 */
$i6_table = static function ( string $title, string $first, array $rows ): void {
	echo '<section class="i6-panel"><h2>' . esc_html( $title ) . '</h2>';
	if ( ! $rows ) {
		echo '<p class="i6-empty">' . esc_html__( 'No sales in this period.', 'iron6-core' ) . '</p></section>';
		return;
	}
	echo '<table class="widefat striped"><thead><tr><th>' . esc_html( $first ) . '</th><th class="num">' . esc_html__( 'Items sold', 'iron6-core' ) . '</th><th class="num">' . esc_html__( 'Net sales', 'iron6-core' ) . '</th></tr></thead><tbody>';
	foreach ( $rows as $row ) {
		printf( '<tr><td>%s</td><td class="num">%s</td><td class="num">%s</td></tr>', esc_html( $row['name'] ), esc_html( number_format_i18n( $row['items'] ) ), wp_kses_post( wc_price( $row['net'] ) ) );
	}
	echo '</tbody></table></section>';
};
echo '<div class="i6-cols">';
$i6_table( __( 'Sales by collection', 'iron6-core' ), __( 'Collection', 'iron6-core' ), array_filter( $i6_categories, static fn( $r ) => $r['top'] ) );
$i6_table( __( 'Best-selling products', 'iron6-core' ), __( 'Product', 'iron6-core' ), I6_Reporting::products( $i6_range, 20 ) );
echo '</div>';
$i6_table( __( 'Sales by category', 'iron6-core' ), __( 'Category', 'iron6-core' ), array_filter( $i6_categories, static fn( $r ) => ! $r['top'] ) );
?>
<p><?php esc_html_e( 'Tax, coupon and customer reports are in WooCommerce under Analytics. All figures here come from the same data.', 'iron6-core' ); ?></p>
