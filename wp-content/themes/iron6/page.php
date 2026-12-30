<?php
/**
 * Page.
 *
 * @package Iron6
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	$i6t_wide = has_shortcode( get_the_content(), 'products' ) || ( function_exists( 'is_woocommerce' ) && ( is_cart() || is_checkout() || is_account_page() ) );
	?>
	<div class="container-xxl page-body">
		<article <?php post_class( $i6t_wide ? 'page-wide' : 'page-text' ); ?>>
			<h1 class="page-title"><?php the_title(); ?></h1>
			<?php
			// Cart, checkout and account pages print their own notices.
			if ( function_exists( 'wc_print_notices' ) && ! is_cart() && ! is_checkout() && ! is_account_page() && WC()->session ) {
				wc_print_notices();
			}
			the_content();
			?>
		</article>
	</div>
	<?php
endwhile;
get_footer();
