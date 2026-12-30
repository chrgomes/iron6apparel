<?php
/**
 * Footer.
 *
 * @package Iron6
 */

defined( 'ABSPATH' ) || exit;

$i6t_news = class_exists( 'I6_Newsletter' );
// phpcs:ignore WordPress.Security.NonceVerification -- Chooses from fixed messages.
$i6t_state    = sanitize_key( wp_unslash( $_GET['i6_news'] ?? '' ) );
$i6t_messages = array(
	'check'        => __( 'Almost done. Check your inbox and confirm your email address.', 'iron6' ),
	'confirmed'    => __( 'You are subscribed. Welcome.', 'iron6' ),
	'unsubscribed' => __( 'You are unsubscribed and will not hear from us again.', 'iron6' ),
	'invalid'      => __( 'That did not work. Check your email address, tick the box, and try again.', 'iron6' ),
);
?>
</main>
<?php if ( $i6t_news && ! ( function_exists( 'is_checkout' ) && is_checkout() ) ) : ?>
<section class="newsletter" id="newsletter" aria-labelledby="newsletter-title">
	<div class="container-xxl newsletter__row">
		<div>
			<h2 id="newsletter-title"><?php esc_html_e( 'New drops, first.', 'iron6' ); ?></h2>
			<p><?php esc_html_e( 'New products and offers by email.', 'iron6' ); ?></p>
		</div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php if ( isset( $i6t_messages[ $i6t_state ] ) ) : ?>
				<p class="newsletter__note" role="status"><?php echo esc_html( $i6t_messages[ $i6t_state ] ); ?></p>
			<?php endif; ?>
			<input type="hidden" name="action" value="i6_subscribe">
			<p class="i6-hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
			<div class="newsletter__field">
				<label class="visually-hidden" for="news-email"><?php esc_html_e( 'Email address', 'iron6' ); ?></label>
				<input id="news-email" type="email" name="email" autocomplete="email" placeholder="<?php esc_attr_e( 'Email address', 'iron6' ); ?>" required>
				<button class="button"><?php esc_html_e( 'Subscribe', 'iron6' ); ?></button>
			</div>
			<label class="newsletter__consent"><input type="checkbox" name="consent" value="1" required> <span><?php echo esc_html( I6_Newsletter::consent_text() ); ?></span></label>
		</form>
	</div>
</section>
<?php endif; ?>
<footer class="site-footer">
	<div class="container-xxl">
		<div class="site-footer__grid">
			<div class="site-footer__brand">
				<?php i6t_logo( 200 ); ?>
				<?php $i6t_social = function_exists( 'i6_social_links' ) ? i6_social_links() : array(); ?>
				<?php if ( $i6t_social ) : ?>
					<ul class="site-footer__social">
						<?php foreach ( $i6t_social as $i6t_label => $i6t_url ) : ?>
							<li><a href="<?php echo esc_url( $i6t_url ); ?>" rel="noopener" target="_blank"><?php echo esc_html( $i6t_label ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
			<?php
			foreach ( array(
				'footer_shop'    => __( 'Shop', 'iron6' ),
				'footer_help'    => __( 'Help', 'iron6' ),
				'footer_company' => __( 'Company', 'iron6' ),
			) as $i6t_loc => $i6t_title ) :
				if ( ! has_nav_menu( $i6t_loc ) ) {
					continue;
				}
				?>
				<nav aria-label="<?php echo esc_attr( $i6t_title ); ?>">
					<h2><?php echo esc_html( $i6t_title ); ?></h2>
					<?php
					wp_nav_menu(
						array(
							'theme_location' => $i6t_loc,
							'container'      => false,
							'depth'          => 1,
						)
					);
					?>
				</nav>
			<?php endforeach; ?>
		</div>
		<p class="site-footer__legal">&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?>
			<?php if ( class_exists( 'I6_Integrations' ) && I6_Integrations::enabled() ) : ?>
				<a href="#" data-i6-consent><?php esc_html_e( 'Cookie choices', 'iron6' ); ?></a>
			<?php endif; ?>
		</p>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
