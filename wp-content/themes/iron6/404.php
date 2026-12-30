<?php
/**
 * Not found.
 *
 * @package Iron6
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="container-xxl page-body page-text">
	<h1 class="page-title"><?php esc_html_e( 'Page not found', 'iron6' ); ?></h1>
	<p><?php esc_html_e( 'That page has moved or no longer exists. Search the store or start from the shop.', 'iron6' ); ?></p>
	<?php if ( class_exists( 'WooCommerce' ) ) : ?>
		<?php get_product_search_form(); ?>
		<p><a class="button" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Go to the shop', 'iron6' ); ?></a></p>
	<?php endif; ?>
</div>
<?php
get_footer();
