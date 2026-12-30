<?php
/**
 * Coming-soon page shown to visitors before launch, with the newsletter form.
 *
 * Overrides the WooCommerce template of the same name. Compare the two when WooCommerce raises its version.
 *
 * @package Iron6
 * @version 11.4.0
 */

defined( 'ABSPATH' ) || exit;

$i6t_social  = function_exists( 'i6_social_links' ) ? i6_social_links() : array();
$i6t_base    = WC()->countries;
$i6t_street  = trim( $i6t_base->get_base_address() . ' ' . $i6t_base->get_base_address_2() );
$i6t_address = $i6t_street ? implode( ', ', array_filter( array( get_bloginfo( 'name' ), $i6t_street, $i6t_base->get_base_city(), trim( $i6t_base->get_base_state() . ' ' . $i6t_base->get_base_postcode() ) ) ) ) : '';
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'woocommerce-coming-soon-classic-page' ); ?>>
<?php wp_body_open(); ?>
<main class="hero soon">
	<div class="container-xxl hero__copy">
		<?php i6t_logo( 200, true ); ?>
		<h1><?php esc_html_e( 'Coming soon', 'iron6' ); ?></h1>
		<?php if ( get_bloginfo( 'description' ) ) : ?>
			<p><?php echo esc_html( get_bloginfo( 'description' ) ); ?></p>
		<?php endif; ?>
		<?php if ( class_exists( 'I6_Newsletter' ) ) : ?>
			<div class="soon__form" id="newsletter">
				<h2><?php esc_html_e( 'Be first to know when we open.', 'iron6' ); ?></h2>
				<?php get_template_part( 'template-parts/newsletter-form', null, array( 'source' => 'coming-soon' ) ); ?>
			</div>
		<?php endif; ?>
		<ul class="soon__links">
			<?php foreach ( $i6t_social as $i6t_label => $i6t_url ) : ?>
				<li><a href="<?php echo esc_url( $i6t_url ); ?>" rel="noopener" target="_blank"><?php echo esc_html( $i6t_label ); ?></a></li>
			<?php endforeach; ?>
			<li><a href="<?php echo esc_url( wp_login_url() ); ?>"><?php esc_html_e( 'Staff sign-in', 'iron6' ); ?></a></li>
			<?php if ( $i6t_address ) : ?>
				<li><?php echo esc_html( $i6t_address ); ?></li>
			<?php endif; ?>
		</ul>
	</div>
</main>
<?php wp_footer(); ?>
</body>
</html>
