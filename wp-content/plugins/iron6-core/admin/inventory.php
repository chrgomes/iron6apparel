<?php
/**
 * Inventory screen.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification -- Read-only filters.
$i6_filter = sanitize_key( wp_unslash( $_GET['filter'] ?? 'all' ) );
$i6_search = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );
// phpcs:enable
$i6_totals = I6_Inventory::totals();
$i6_tabs   = array(
	'all'       => __( 'All stock', 'iron6-core' ),
	'low'       => __( 'Low', 'iron6-core' ),
	'out'       => __( 'Sold out', 'iron6-core' ),
	'movements' => __( 'Movement history', 'iron6-core' ),
);
$i6_filter = isset( $i6_tabs[ $i6_filter ] ) ? $i6_filter : 'all';
$i6_per    = 50;
$i6_offset = ( I6_Admin::paged() - 1 ) * $i6_per;
$i6_locs   = I6_Inventory::locations();
?>
<p>
	<?php
	/* translators: 1: units, 2: retail value. */
	echo wp_kses_post( sprintf( __( '%1$s units on hand, worth %2$s at current prices.', 'iron6-core' ), '<strong>' . number_format_i18n( $i6_totals->units ) . '</strong>', '<strong>' . wc_price( $i6_totals->value ) . '</strong>' ) );
	?>
</p>

<section class="i6-panel">
	<h2><?php esc_html_e( 'Adjust stock', 'iron6-core' ); ?></h2>
	<form class="i6-inline" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="i6_adjust_stock">
		<?php wp_nonce_field( 'i6_adjust_stock' ); ?>
		<label>SKU <input type="text" name="sku" required placeholder="I6-M-TEE-001-BLK-M"></label>
		<label><?php esc_html_e( 'Change', 'iron6-core' ); ?>
			<select name="mode"><option value="add"><?php esc_html_e( 'Add', 'iron6-core' ); ?></option><option value="remove"><?php esc_html_e( 'Remove', 'iron6-core' ); ?></option><option value="set"><?php esc_html_e( 'Set to', 'iron6-core' ); ?></option></select></label>
		<label><?php esc_html_e( 'Quantity', 'iron6-core' ); ?> <input type="number" name="qty" min="0" step="1" required></label>
		<label><?php esc_html_e( 'Reason', 'iron6-core' ); ?>
			<select name="reason">
				<?php foreach ( array( 'received', 'count', 'damaged', 'correction' ) as $i6_key ) : ?>
					<option value="<?php echo esc_attr( $i6_key ); ?>"><?php echo esc_html( I6_Stock_Movements::reasons()[ $i6_key ] ); ?></option>
				<?php endforeach; ?>
			</select></label>
		<label><?php esc_html_e( 'Location', 'iron6-core' ); ?>
			<select name="location">
				<?php foreach ( $i6_locs as $i6_loc ) : ?>
					<option value="<?php echo esc_attr( $i6_loc->id ); ?>"><?php echo esc_html( $i6_loc->code ); ?></option>
				<?php endforeach; ?>
			</select></label>
		<label><?php esc_html_e( 'Note', 'iron6-core' ); ?> <input type="text" name="note" maxlength="255"></label>
		<button class="button button-primary"><?php esc_html_e( 'Save adjustment', 'iron6-core' ); ?></button>
	</form>
</section>

<nav class="i6-periods" aria-label="<?php esc_attr_e( 'Stock view', 'iron6-core' ); ?>">
	<?php foreach ( $i6_tabs as $i6_key => $i6_label ) : ?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=iron6-inventory&filter=' . $i6_key ) ); ?>"<?php echo $i6_key === $i6_filter ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $i6_label ); ?></a>
	<?php endforeach; ?>
</nav>

<section class="i6-panel">
	<div class="i6-panel__head">
		<form method="get"><input type="hidden" name="page" value="iron6-inventory"><input type="hidden" name="filter" value="<?php echo esc_attr( $i6_filter ); ?>">
			<label><span class="screen-reader-text"><?php esc_html_e( 'Search', 'iron6-core' ); ?></span><input type="search" name="s" value="<?php echo esc_attr( $i6_search ); ?>" placeholder="<?php esc_attr_e( 'SKU or name', 'iron6-core' ); ?>"></label> <button class="button"><?php esc_html_e( 'Search', 'iron6-core' ); ?></button></form>
		<?php I6_Admin::export_link( 'movements' === $i6_filter ? 'movements' : 'stock' ); ?>
	</div>
	<div class="i6-scroll">
	<?php
	if ( 'movements' === $i6_filter ) :
		$i6_data  = I6_Stock_Movements::query(
			array(
				'sku'    => $i6_search,
				'limit'  => $i6_per,
				'offset' => $i6_offset,
			)
		);
		$i6_codes = wp_list_pluck( $i6_locs, 'code', 'id' );
		?>
		<table class="widefat striped"><thead><tr><th><?php esc_html_e( 'When', 'iron6-core' ); ?></th><th>SKU</th><th class="num"><?php esc_html_e( 'Before', 'iron6-core' ); ?></th><th class="num"><?php esc_html_e( 'Change', 'iron6-core' ); ?></th><th class="num"><?php esc_html_e( 'After', 'iron6-core' ); ?></th><th><?php esc_html_e( 'Reason', 'iron6-core' ); ?></th><th><?php esc_html_e( 'Location', 'iron6-core' ); ?></th><th><?php esc_html_e( 'By', 'iron6-core' ); ?></th><th><?php esc_html_e( 'Note', 'iron6-core' ); ?></th></tr></thead><tbody>
		<?php
		foreach ( $i6_data['rows'] as $i6_row ) :
			$i6_user = $i6_row->user_id ? get_userdata( $i6_row->user_id ) : false;
			?>
			<tr>
				<td><?php echo esc_html( get_date_from_gmt( $i6_row->created_at, 'M j, Y H:i' ) ); ?></td>
				<td><code><?php echo esc_html( $i6_row->sku ); ?></code></td>
				<td class="num"><?php echo esc_html( (float) $i6_row->qty_before ); ?></td>
				<td class="num"><?php echo esc_html( ( $i6_row->qty_change > 0 ? '+' : '' ) . (float) $i6_row->qty_change ); ?></td>
				<td class="num"><?php echo esc_html( (float) $i6_row->qty_after ); ?></td>
				<td><?php echo esc_html( I6_Stock_Movements::reasons()[ $i6_row->reason ] ?? $i6_row->reason ); ?><?php echo $i6_row->order_id ? ' <a href="' . esc_url( admin_url( 'admin.php?page=wc-orders&action=edit&id=' . (int) $i6_row->order_id ) ) . '">#' . (int) $i6_row->order_id . '</a>' : ''; ?></td>
				<td><?php echo esc_html( $i6_codes[ $i6_row->location_id ] ?? '' ); ?></td>
				<td><?php echo esc_html( $i6_user ? $i6_user->display_name : __( 'Store', 'iron6-core' ) ); ?></td>
				<td><?php echo esc_html( $i6_row->note ); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody></table>
		<?php
	else :
		$i6_data = I6_Inventory::stock(
			array(
				'filter' => $i6_filter,
				'search' => $i6_search,
				'limit'  => $i6_per,
				'offset' => $i6_offset,
			)
		);
		?>
		<table class="widefat striped"><thead><tr><th>SKU</th><th><?php esc_html_e( 'Product', 'iron6-core' ); ?></th><th class="num"><?php esc_html_e( 'In stock', 'iron6-core' ); ?></th><th class="num"><?php esc_html_e( 'Low at', 'iron6-core' ); ?></th><th><?php esc_html_e( 'State', 'iron6-core' ); ?></th></tr></thead><tbody>
		<?php foreach ( $i6_data['rows'] as $i6_row ) : ?>
			<?php $i6_state = $i6_row->stock_quantity <= 0 ? 'out' : ( $i6_row->stock_quantity <= $i6_row->low_at ? 'low' : 'ok' ); ?>
			<tr><td><code><?php echo esc_html( $i6_row->sku ); ?></code></td><td><?php echo esc_html( $i6_row->name ); ?></td><td class="num"><?php echo esc_html( (float) $i6_row->stock_quantity ); ?></td><td class="num"><?php echo esc_html( $i6_row->low_at ); ?></td><td><span class="i6-state i6-state--<?php echo esc_attr( $i6_state ); ?>"><?php echo esc_html( 'ok' === $i6_state ? __( 'In stock', 'iron6-core' ) : $i6_tabs[ $i6_state ] ); ?></span></td></tr>
		<?php endforeach; ?>
		</tbody></table>
	<?php endif; ?>
	</div>
	<?php if ( ! $i6_data['rows'] ) : ?>
		<p class="i6-empty"><?php esc_html_e( 'Nothing to show here.', 'iron6-core' ); ?></p>
	<?php endif; ?>
	<?php I6_Admin::pager( $i6_data['total'], $i6_per ); ?>
</section>

<section class="i6-panel">
	<h2><?php esc_html_e( 'Warehouse locations', 'iron6-core' ); ?></h2>
	<p><?php esc_html_e( 'Locations label stock adjustments. WooCommerce keeps one sellable quantity per SKU across all of them.', 'iron6-core' ); ?></p>
	<ul><?php foreach ( $i6_locs as $i6_loc ) : ?>
		<li><code><?php echo esc_html( $i6_loc->code ); ?></code> <?php echo esc_html( $i6_loc->name ); ?></li>
	<?php endforeach; ?></ul>
	<form class="i6-inline" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="i6_add_location"><?php wp_nonce_field( 'i6_add_location' ); ?>
		<label><?php esc_html_e( 'Code', 'iron6-core' ); ?> <input type="text" name="code" required maxlength="32"></label>
		<label><?php esc_html_e( 'Name', 'iron6-core' ); ?> <input type="text" name="name" required maxlength="190"></label>
		<button class="button"><?php esc_html_e( 'Add location', 'iron6-core' ); ?></button>
	</form>
</section>
