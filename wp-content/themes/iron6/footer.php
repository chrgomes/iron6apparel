<?php
/**
 * Footer.
 *
 * @package Iron6
 */

defined( 'ABSPATH' ) || exit;

$i6t_news = class_exists( 'I6_Newsletter' );
?>
</main>
<?php if ( $i6t_news && ! ( function_exists( 'is_checkout' ) && is_checkout() ) ) : ?>
<section class="newsletter" id="newsletter" aria-labelledby="newsletter-title">
	<div class="container-xxl newsletter__row">
		<div>
			<h2 id="newsletter-title"><?php esc_html_e( 'New drops, first.', 'iron6' ); ?></h2>
			<p><?php esc_html_e( 'New products and offers by email.', 'iron6' ); ?></p>
		</div>
		<?php get_template_part( 'template-parts/newsletter-form' ); ?>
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
