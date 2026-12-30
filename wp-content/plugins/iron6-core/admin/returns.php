<?php
/**
 * Returns screen.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification -- Read-only filters.
$i6_id     = absint( $_GET['return'] ?? 0 );
$i6_status = sanitize_key( wp_unslash( $_GET['status'] ?? '' ) );
// phpcs:enable
$i6_labels = I6_Returns::statuses();

if ( $i6_id ) :
	$i6_request = I6_Returns::get( $i6_id );
	$i6_order   = $i6_request ? wc_get_order( $i6_request->order_id ) : false;
	if ( ! $i6_order ) {
		echo '<p>' . esc_html__( 'That return was not found.', 'iron6-core' ) . '</p>';
		return;
	}
	?>
	<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=iron6-returns' ) ); ?>"><?php esc_html_e( 'All returns', 'iron6-core' ); ?></a></p>
	<section class="i6-panel">
		<h2><?php echo esc_html( sprintf( '#%d: %s', $i6_id, $i6_labels[ $i6_request->status ] ) ); ?></h2>
		<table class="form-table"><tbody>
			<tr><th><?php esc_html_e( 'Order', 'iron6-core' ); ?></th><td><a href="<?php echo esc_url( $i6_order->get_edit_order_url() ); ?>">#<?php echo esc_html( $i6_order->get_order_number() ); ?></a>, <?php echo esc_html( $i6_order->get_formatted_billing_full_name() ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Items', 'iron6-core' ); ?></th><td><ul>
				<?php foreach ( (array) json_decode( $i6_request->items, true ) as $i6_item_id => $i6_qty ) : ?>
					<?php $i6_item = $i6_order->get_item( $i6_item_id ); ?>
					<li><?php echo esc_html( ( $i6_item ? $i6_item->get_name() : '#' . $i6_item_id ) . ' x ' . $i6_qty ); ?></li>
				<?php endforeach; ?>
			</ul></td></tr>
			<tr><th><?php esc_html_e( 'Customer wants', 'iron6-core' ); ?></th><td><?php echo esc_html( 'exchange' === $i6_request->resolution ? __( 'An exchange', 'iron6-core' ) : __( 'A refund', 'iron6-core' ) ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Reason', 'iron6-core' ); ?></th><td><?php echo esc_html( I6_Returns::reasons()[ $i6_request->reason ] ?? $i6_request->reason ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Customer note', 'iron6-core' ); ?></th><td><?php echo nl2br( esc_html( $i6_request->customer_note ) ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Your last message', 'iron6-core' ); ?></th><td><?php echo nl2br( esc_html( $i6_request->admin_note ) ); ?></td></tr>
		</tbody></table>
		<?php if ( 'received' === $i6_request->status ) : ?>
			<p><?php esc_html_e( 'Refund and restock from the order screen (Refund button, with "Restock refunded items" ticked), then mark this return completed. For an exchange, create a new order for the replacement.', 'iron6-core' ); ?></p>
		<?php endif; ?>
		<?php $i6_next = I6_Returns::transitions()[ $i6_request->status ] ?? array(); ?>
		<?php if ( $i6_next ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="i6_return_status"><input type="hidden" name="id" value="<?php echo esc_attr( $i6_id ); ?>">
				<?php wp_nonce_field( 'i6_return_' . $i6_id ); ?>
				<p><label for="i6-note"><?php esc_html_e( 'Message to the customer (return address, label link, or reason)', 'iron6-core' ); ?></label><br><textarea id="i6-note" name="note" rows="4" class="large-text"></textarea></p>
				<?php foreach ( $i6_next as $i6_key ) : ?>
					<button class="button <?php echo 'rejected' === $i6_key ? '' : 'button-primary'; ?>" name="status" value="<?php echo esc_attr( $i6_key ); ?>"><?php echo esc_html( /* translators: %s: status. */ sprintf( __( 'Mark as %s', 'iron6-core' ), strtolower( $i6_labels[ $i6_key ] ) ) ); ?></button>
				<?php endforeach; ?>
			</form>
		<?php endif; ?>
	</section>
	<?php
	return;
endif;

$i6_data = I6_Returns::query( $i6_status, 25, ( I6_Admin::paged() - 1 ) * 25 );
?>
<nav class="i6-periods" aria-label="<?php esc_attr_e( 'Return status', 'iron6-core' ); ?>">
	<?php foreach ( array( '' => __( 'All', 'iron6-core' ) ) + $i6_labels as $i6_key => $i6_label ) : ?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=iron6-returns&status=' . $i6_key ) ); ?>"<?php echo $i6_key === $i6_status ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $i6_label ); ?></a>
	<?php endforeach; ?>
</nav>
<section class="i6-panel">
	<?php if ( ! $i6_data['rows'] ) : ?>
		<p class="i6-empty"><?php esc_html_e( 'No returns here. Customers request them from a completed order in their account or on the order tracking page.', 'iron6-core' ); ?></p>
	<?php else : ?>
	<table class="widefat striped"><thead><tr><th><?php esc_html_e( 'Return', 'iron6-core' ); ?></th><th><?php esc_html_e( 'Order', 'iron6-core' ); ?></th><th><?php esc_html_e( 'Requested', 'iron6-core' ); ?></th><th><?php esc_html_e( 'Reason', 'iron6-core' ); ?></th><th><?php esc_html_e( 'Status', 'iron6-core' ); ?></th></tr></thead><tbody>
		<?php foreach ( $i6_data['rows'] as $i6_row ) : ?>
			<tr><td><a href="<?php echo esc_url( admin_url( 'admin.php?page=iron6-returns&return=' . (int) $i6_row->id ) ); ?>">#<?php echo (int) $i6_row->id; ?></a></td><td>#<?php echo (int) $i6_row->order_id; ?></td><td><?php echo esc_html( get_date_from_gmt( $i6_row->created_at, 'M j, Y' ) ); ?></td><td><?php echo esc_html( I6_Returns::reasons()[ $i6_row->reason ] ?? $i6_row->reason ); ?></td><td><?php echo esc_html( $i6_labels[ $i6_row->status ] ); ?></td></tr>
		<?php endforeach; ?>
	</tbody></table>
		<?php I6_Admin::pager( $i6_data['total'], 25 ); ?>
	<?php endif; ?>
</section>
