<?php
/**
 * Newsletter screen.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

global $wpdb;
// phpcs:disable WordPress.DB.DirectDatabaseQuery
$i6_counts = $wpdb->get_results( $wpdb->prepare( 'SELECT status, COUNT(*) AS n FROM %i GROUP BY status', i6_table( 'subscribers' ) ), OBJECT_K );
$i6_rows   = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id DESC LIMIT 50 OFFSET %d', i6_table( 'subscribers' ), ( I6_Admin::paged() - 1 ) * 50 ) );
// phpcs:enable
$i6_labels = array(
	'subscribed'   => __( 'Subscribed', 'iron6-core' ),
	'pending'      => __( 'Waiting for confirmation', 'iron6-core' ),
	'unsubscribed' => __( 'Unsubscribed', 'iron6-core' ),
);
?>
<section class="i6-panel">
	<div class="i6-panel__head"><p>
		<?php
		foreach ( $i6_labels as $i6_key => $i6_label ) {
			echo '<strong>' . (int) ( $i6_counts[ $i6_key ]->n ?? 0 ) . '</strong> ' . esc_html( strtolower( $i6_label ) ) . '&ensp;';
		}
		?>
	</p><?php I6_Admin::export_link( 'subscribers' ); ?></div>
	<p><?php esc_html_e( 'The download holds confirmed subscribers only, with proof of consent and a personal unsubscribe link to include in every email.', 'iron6-core' ); ?></p>
	<?php if ( ! $i6_rows ) : ?>
		<p class="i6-empty"><?php esc_html_e( 'No sign-ups yet.', 'iron6-core' ); ?></p>
	<?php else : ?>
	<table class="widefat striped"><thead><tr><th><?php esc_html_e( 'Email', 'iron6-core' ); ?></th><th><?php esc_html_e( 'Status', 'iron6-core' ); ?></th><th><?php esc_html_e( 'Source', 'iron6-core' ); ?></th><th><?php esc_html_e( 'Consent given', 'iron6-core' ); ?></th></tr></thead><tbody>
		<?php foreach ( $i6_rows as $i6_row ) : ?>
			<tr><td><?php echo esc_html( $i6_row->email ); ?></td><td><?php echo esc_html( $i6_labels[ $i6_row->status ] ?? $i6_row->status ); ?></td><td><?php echo esc_html( $i6_row->source ); ?></td><td><?php echo $i6_row->consented_at ? esc_html( get_date_from_gmt( $i6_row->consented_at, 'M j, Y H:i' ) ) : ''; ?></td></tr>
		<?php endforeach; ?>
	</tbody></table>
		<?php I6_Admin::pager( (int) array_sum( wp_list_pluck( $i6_counts, 'n' ) ), 50 ); ?>
	<?php endif; ?>
</section>
