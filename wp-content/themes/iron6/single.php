<?php
/**
 * Single post.
 *
 * @package Iron6
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	?>
	<div class="container-xxl page-body"><article <?php post_class( 'page-text' ); ?>>
		<h1 class="page-title"><?php the_title(); ?></h1>
		<?php
		the_post_thumbnail( 'large' );
		the_content();
		wp_link_pages();
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
		?>
	</article></div>
	<?php
endwhile;
get_footer();
