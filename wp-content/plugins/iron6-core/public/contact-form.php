<?php
/**
 * Contact form shortcode and store-email shortcode.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

/** [i6_contact_form] */
function i6_contact_form(): string {
	ob_start();
	// phpcs:ignore WordPress.Security.NonceVerification
	$state = sanitize_key( wp_unslash( $_GET['i6_contact'] ?? '' ) );
	if ( 'sent' === $state ) {
		echo '<p class="i6-form-note" role="status" id="contact-form">' . esc_html__( 'Thanks. Your message has been sent and we will reply by email.', 'iron6-core' ) . '</p>';
		return ob_get_clean();
	}
	?>
	<form class="i6-form" id="contact-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php if ( 'error' === $state ) : ?>
			<p class="i6-form-note i6-form-note--error" role="alert"><?php esc_html_e( 'Your message was not sent. Check your email address and message, then try again.', 'iron6-core' ); ?></p>
		<?php endif; ?>
		<input type="hidden" name="action" value="i6_contact">
		<p class="i6-hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
		<p><label for="i6-c-name"><?php esc_html_e( 'Name', 'iron6-core' ); ?></label><input id="i6-c-name" name="i6_name" type="text" autocomplete="name" required maxlength="120"></p>
		<p><label for="i6-c-email"><?php esc_html_e( 'Email', 'iron6-core' ); ?></label><input id="i6-c-email" name="i6_email" type="email" autocomplete="email" required maxlength="190"></p>
		<p><label for="i6-c-order"><?php esc_html_e( 'Order number (optional)', 'iron6-core' ); ?></label><input id="i6-c-order" name="i6_order" type="text" maxlength="40"></p>
		<p><label for="i6-c-msg"><?php esc_html_e( 'Message', 'iron6-core' ); ?></label><textarea id="i6-c-msg" name="i6_message" rows="6" required maxlength="5000"></textarea></p>
		<button type="submit" class="button alt"><?php esc_html_e( 'Send message', 'iron6-core' ); ?></button>
	</form>
	<?php
	return ob_get_clean();
}
add_shortcode( 'i6_contact_form', 'i6_contact_form' );

/** [i6_return_window] */
add_shortcode( 'i6_return_window', static fn() => (string) (int) i6_setting( 'return_window' ) );

/** Send the message. The form sits on a cached page, so it uses a honeypot and throttle rather than a nonce. */
function i6_contact_submit(): void {
	// phpcs:disable WordPress.Security.NonceVerification
	$email   = sanitize_email( wp_unslash( $_POST['i6_email'] ?? '' ) );
	$name    = sanitize_text_field( wp_unslash( $_POST['i6_name'] ?? '' ) );
	$order   = sanitize_text_field( wp_unslash( $_POST['i6_order'] ?? '' ) );
	$message = sanitize_textarea_field( wp_unslash( $_POST['i6_message'] ?? '' ) );
	$bot     = ! empty( $_POST['website'] );
	// phpcs:enable
	$ok = is_email( $email ) && $message && ! i6_throttled( 'contact' );
	if ( $ok && ! $bot ) {
		$ok = wp_mail(
			get_option( 'woocommerce_email_from_address', get_option( 'admin_email' ) ),
			/* translators: %s: sender. */
			sprintf( __( 'Website message from %s', 'iron6-core' ), $name ),
			"Name: {$name}\nEmail: {$email}\nOrder: {$order}\n\n{$message}",
			array( "Reply-To: {$email}" )
		);
	}
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/contact/' );
	wp_safe_redirect( add_query_arg( 'i6_contact', $ok ? 'sent' : 'error', $back ) . '#contact-form' );
	exit;
}
add_action( 'admin_post_i6_contact', 'i6_contact_submit' );
add_action( 'admin_post_nopriv_i6_contact', 'i6_contact_submit' );
