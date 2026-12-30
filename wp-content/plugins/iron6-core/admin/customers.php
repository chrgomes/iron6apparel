<?php
/**
 * Customers screen.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

$i6_search = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
$i6_data   = I6_Reporting::customers( I6_Admin::paged(), $i6_search );
?>
<section class="i6-panel">
	<form method="get"><input type="hidden" name="page" value="iron6-customers"><label><span class="screen-reader-text"><?php esc_html_e( 'Search', 'iron6-core' ); ?></span><input type="search" name="s" value="<?php echo esc_attr( $i6_search ); ?>" placeholder="<?php esc_attr_e( 'Name or email', 'iron6-core' ); ?>"></label> <button class="button"><?php esc_html_e( 'Search', 'iron6-core' ); ?></button></form>
	<?php if ( ! $i6_data['rows'] ) : ?>
		<p class="i6-empty"><?php esc_html_e( 'No customers found.', 'iron6-core' ); ?></p>
	<?php else : ?>
	<div class="i6-scroll"><table class="widefat striped"><thead><tr><th><?php esc_html_e( 'Customer', 'iron6-core' ); ?></th><th><?php esc_html_e( 'Email', 'iron6-core' ); ?></th><th><?php esc_html_e( 'Location', 'iron6-core' ); ?></th><th class="num"><?php esc_html_e( 'Orders', 'iron6-core' ); ?></th><th class="num"><?php esc_html_e( 'Average order', 'iron6-core' ); ?></th><th class="num"><?php esc_html_e( 'Lifetime spend', 'iron6-core' ); ?></th><th><?php esc_html_e( 'Last order', 'iron6-core' ); ?></th><th></th></tr></thead><tbody>
		<?php foreach ( $i6_data['rows'] as $i6_row ) : ?>
			<tr>
				<td><?php echo esc_html( $i6_row['name'] ); ?></td>
				<td><?php echo esc_html( $i6_row['email'] ); ?></td>
				<td><?php echo esc_html( implode( ', ', array_filter( array( $i6_row['city'], $i6_row['state'] ) ) ) ); ?></td>
				<td class="num"><?php echo esc_html( $i6_row['orders_count'] ); ?></td>
				<td class="num"><?php echo wp_kses_post( wc_price( $i6_row['avg_order_value'] ) ); ?></td>
				<td class="num"><?php echo wp_kses_post( wc_price( $i6_row['total_spend'] ) ); ?></td>
				<td><?php echo $i6_row['date_last_order'] ? esc_html( wp_date( 'M j, Y', strtotime( $i6_row['date_last_order'] ) ) ) : ''; ?></td>
				<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-orders&search-filter=customers&s=' . rawurlencode( $i6_row['email'] ) ) ); ?>"><?php esc_html_e( 'Orders', 'iron6-core' ); ?></a></td>
			</tr>
		<?php endforeach; ?>
	</tbody></table></div>
		<?php I6_Admin::pager( $i6_data['total'], 25 ); ?>
	<?php endif; ?>
</section>
