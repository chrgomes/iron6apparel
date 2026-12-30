<?php
/**
 * Audit log screen.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

global $wpdb;
// phpcs:disable WordPress.DB.DirectDatabaseQuery
$i6_total = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', i6_table( 'audit_logs' ) ) );
$i6_rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id DESC LIMIT 100 OFFSET %d', i6_table( 'audit_logs' ), ( I6_Admin::paged() - 1 ) * 100 ) );
// phpcs:enable
?>
<section class="i6-panel">
	<div class="i6-scroll"><table class="widefat striped"><thead><tr><th><?php esc_html_e( 'When', 'iron6-core' ); ?></th><th><?php esc_html_e( 'Who', 'iron6-core' ); ?></th><th><?php esc_html_e( 'Action', 'iron6-core' ); ?></th><th><?php esc_html_e( 'Detail', 'iron6-core' ); ?></th></tr></thead><tbody>
		<?php
		foreach ( $i6_rows as $i6_row ) :
			$i6_user = $i6_row->user_id ? get_userdata( $i6_row->user_id ) : false;
			?>
			<tr><td><?php echo esc_html( get_date_from_gmt( $i6_row->created_at, 'M j, Y H:i' ) ); ?></td><td><?php echo esc_html( $i6_user ? $i6_user->display_name : __( 'Store or customer', 'iron6-core' ) ); ?></td><td><?php echo esc_html( str_replace( '_', ' ', $i6_row->action ) ); ?></td><td><?php echo esc_html( $i6_row->summary ); ?></td></tr>
		<?php endforeach; ?>
	</tbody></table></div>
	<?php I6_Admin::pager( $i6_total, 100 ); ?>
</section>
