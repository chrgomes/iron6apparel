<?php
/**
 * Newsletter form. Pass `source` in the arguments to record where consent was given.
 *
 * @package Iron6
 */

defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Security.NonceVerification -- Chooses from fixed messages.
$i6t_state    = sanitize_key( wp_unslash( $_GET['i6_news'] ?? '' ) );
$i6t_messages = array(
	'check'        => __( 'Almost done. Check your inbox and confirm your email address.', 'iron6' ),
	'confirmed'    => __( 'You are subscribed. Welcome.', 'iron6' ),
	'unsubscribed' => __( 'You are unsubscribed and will not hear from us again.', 'iron6' ),
	'invalid'      => __( 'That did not work. Check your email address, tick the box, and try again.', 'iron6' ),
);
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<?php if ( isset( $i6t_messages[ $i6t_state ] ) ) : ?>
		<p class="newsletter__note" role="status"><?php echo esc_html( $i6t_messages[ $i6t_state ] ); ?></p>
	<?php endif; ?>
	<input type="hidden" name="action" value="i6_subscribe">
	<input type="hidden" name="source" value="<?php echo esc_attr( $args['source'] ?? 'footer' ); ?>">
	<p class="i6-hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
	<div class="newsletter__field">
		<label class="visually-hidden" for="news-email"><?php esc_html_e( 'Email address', 'iron6' ); ?></label>
		<input id="news-email" type="email" name="email" autocomplete="email" placeholder="<?php esc_attr_e( 'Email address', 'iron6' ); ?>" required>
		<button class="button"><?php esc_html_e( 'Subscribe', 'iron6' ); ?></button>
	</div>
	<label class="newsletter__consent"><input type="checkbox" name="consent" value="1" required> <span><?php echo esc_html( I6_Newsletter::consent_text() ); ?></span></label>
</form>
