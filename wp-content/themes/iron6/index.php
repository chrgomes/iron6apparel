<?php
/**
 * Fallback listing: posts, archives and site search.
 *
 * @package Iron6
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="container-xxl page-body page-text">
	<h1 class="page-title">
		<?php
		if ( is_search() ) {
			/* translators: %s: search words. */
			echo esc_html( sprintf( __( 'Results for "%s"', 'iron6' ), get_search_query( false ) ) );
		} elseif ( is_archive() ) {
			echo wp_kses_post( get_the_archive_title() );
		} else {
			esc_html_e( 'News', 'iron6' );
		}
		?>
	</h1>
	<?php if ( have_posts() ) : ?>
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article <?php post_class( 'post-row' ); ?>><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><?php the_excerpt(); ?></article>
			<?php
		endwhile;
		the_posts_pagination();
		?>
	<?php else : ?>
		<p><?php esc_html_e( 'Nothing was found.', 'iron6' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
