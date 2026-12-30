<?php
/**
 * Settings and setup screen.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="i6-panel">
	<h2><?php esc_html_e( 'Store setup', 'iron6-core' ); ?></h2>
	<p><?php esc_html_e( 'Sets the currency, Canadian taxes, shipping zones, categories, pages, menus and logo. It fills in what is missing and keeps pages, menus and zones you already have, but it does reset the WooCommerce settings it manages.', 'iron6-core' ); ?></p>
	<fieldset id="i6-taxes">
		<legend><strong><?php esc_html_e( 'Which taxes is the business registered to collect?', 'iron6-core' ); ?></strong></legend>
		<?php
		foreach ( array(
			'gst' => 'GST/HST',
			'bc'  => 'BC PST',
			'sk'  => 'Saskatchewan PST',
			'mb'  => 'Manitoba RST',
			'qc'  => 'Quebec QST',
		) as $i6_key => $i6_label ) :
			?>
			<label class="i6-check"><input type="checkbox" value="<?php echo esc_attr( $i6_key ); ?>" <?php checked( 'gst', $i6_key ); ?>> <?php echo esc_html( $i6_label ); ?></label>
		<?php endforeach; ?>
		<p class="description"><?php esc_html_e( 'Rates for unticked taxes are removed. Confirm registrations and rates with your accountant.', 'iron6-core' ); ?></p>
	</fieldset>
	<p>
		<button type="button" class="button button-primary" data-i6-setup="store"><?php esc_html_e( 'Set up the store', 'iron6-core' ); ?></button>
		<button type="button" class="button" data-i6-setup="samples"><?php esc_html_e( 'Load sample products', 'iron6-core' ); ?></button>
		<button type="button" class="button" data-i6-setup="remove"><?php esc_html_e( 'Remove sample products', 'iron6-core' ); ?></button>
	</p>
	<p id="i6-setup-status" role="status"></p>
</section>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="i6-panel">
	<h2><?php esc_html_e( 'Settings', 'iron6-core' ); ?></h2>
	<input type="hidden" name="action" value="i6_settings"><?php wp_nonce_field( 'i6_settings' ); ?>
	<table class="form-table"><tbody>
		<?php
		$i6_fields = array(
			'return_window' => array( __( 'Return window (days)', 'iron6-core' ), 'number', __( 'Counted from the day the order is completed.', 'iron6-core' ) ),
			'audit_days'    => array( __( 'Keep audit log (days)', 'iron6-core' ), 'number', '' ),
			'ga4_id'        => array( __( 'GA4 measurement ID', 'iron6-core' ), 'text', __( 'Turns on analytics and the cookie choice banner. Leave empty if another plugin adds GA4.', 'iron6-core' ) ),
			'ga4_secret'    => array( __( 'GA4 Measurement Protocol secret', 'iron6-core' ), 'password', i6_setting( 'ga4_secret' ) ? __( 'Saved. Enter a new one to replace it.', 'iron6-core' ) : __( 'Needed only to report refunds.', 'iron6-core' ) ),
			'instagram'     => array( 'Instagram', 'url', '' ),
			'facebook'      => array( 'Facebook', 'url', '' ),
			'tiktok'        => array( 'TikTok', 'url', '' ),
			'youtube'       => array( 'YouTube', 'url', '' ),
		);
		foreach ( $i6_fields as $i6_key => $i6_field ) :
			?>
			<tr><th><label for="i6-<?php echo esc_attr( $i6_key ); ?>"><?php echo esc_html( $i6_field[0] ); ?></label></th><td><input class="regular-text" autocomplete="off" id="i6-<?php echo esc_attr( $i6_key ); ?>" type="<?php echo esc_attr( $i6_field[1] ); ?>" name="i6[<?php echo esc_attr( $i6_key ); ?>]" value="<?php echo 'password' === $i6_field[1] ? '' : esc_attr( i6_setting( $i6_key ) ); ?>"><p class="description"><?php echo esc_html( $i6_field[2] ); ?></p></td></tr>
		<?php endforeach; ?>
		<tr><th><label for="i6-size"><?php esc_html_e( 'Size guide page', 'iron6-core' ); ?></label></th><td>
			<?php
			wp_dropdown_pages(
				array(
					'name'             => 'i6[size_guide_page]',
					'id'               => 'i6-size',
					'selected'         => (int) i6_setting( 'size_guide_page' ),
					'show_option_none' => esc_html__( 'None', 'iron6-core' ),
				)
			);
			?>
		</td></tr>
		<tr><th><?php esc_html_e( 'If the plugin is deleted', 'iron6-core' ); ?></th><td><label><input type="checkbox" name="i6[delete_on_remove]" value="1" <?php checked( i6_setting( 'delete_on_remove' ) ); ?>> <?php esc_html_e( 'Also delete stock history, returns, subscribers and the audit log', 'iron6-core' ); ?></label></td></tr>
	</tbody></table>
	<button class="button button-primary"><?php esc_html_e( 'Save settings', 'iron6-core' ); ?></button>
</form>
