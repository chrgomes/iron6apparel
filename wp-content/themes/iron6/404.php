<?php
/**
 * Not found.
 *
 * @package Iron6
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<section class="hero hero--404">
	<div class="container-xxl hero__copy">
		<p class="hero__code"><?php esc_html_e( 'Error 404', 'iron6' ); ?></p>
		<h1><?php esc_html_e( 'Page not found', 'iron6' ); ?></h1>
		<p><?php esc_html_e( 'That page has moved or no longer exists. Search for what you need, or pick a collection.', 'iron6' ); ?></p>
		<?php if ( class_exists( 'WooCommerce' ) ) : ?>
			<div class="hero__search"><?php get_product_search_form(); ?></div>
			<div class="hero__actions">
				<a class="button" href="<?php echo esc_url( i6t_cat_url( 'men' ) ); ?>"><?php esc_html_e( 'Shop men', 'iron6' ); ?></a>
				<a class="button button--light" href="<?php echo esc_url( i6t_cat_url( 'women' ) ); ?>"><?php esc_html_e( 'Shop women', 'iron6' ); ?></a>
				<a class="button button--ghost" href="<?php echo esc_url( i6t_cat_url( 'accessories' ) ); ?>"><?php esc_html_e( 'Shop accessories', 'iron6' ); ?></a>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php if ( class_exists( 'WooCommerce' ) ) : ?>
<section class="container-xxl section woocommerce" aria-labelledby="new-title">
	<div class="section__head"><h2 id="new-title"><?php esc_html_e( 'New arrivals', 'iron6' ); ?></h2><a href="<?php echo esc_url( i6t_page_url( 'new-arrivals' ) ); ?>"><?php esc_html_e( 'See all new arrivals', 'iron6' ); ?></a></div>
	<?php
	i6t_products(
		array(
			'orderby' => 'date',
			'order'   => 'DESC',
		)
	);
	?>
</section>
<?php endif; ?>
<?php
get_footer();
