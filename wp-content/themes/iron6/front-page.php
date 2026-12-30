<?php
/**
 * Homepage.
 *
 * @package Iron6
 */

defined( 'ABSPATH' ) || exit;

get_header();
$i6t_hero = (int) get_theme_mod( 'i6_hero_image' );
?>
<section class="hero<?php echo $i6t_hero ? ' hero--photo' : ''; ?>">
	<?php
	if ( $i6t_hero ) {
		echo wp_get_attachment_image(
			$i6t_hero,
			'full',
			false,
			array(
				'class'         => 'hero__photo',
				'sizes'         => '100vw',
				'loading'       => 'eager',
				'fetchpriority' => 'high',
			)
		);
	}
	?>
	<div class="container-xxl hero__copy">
		<h1><?php echo esc_html( i6t_home( 'hero_title' ) ); ?></h1>
		<p><?php echo esc_html( i6t_home( 'hero_text' ) ); ?></p>
		<div class="hero__actions">
			<a class="button" href="<?php echo esc_url( i6t_cat_url( 'men' ) ); ?>"><?php esc_html_e( 'Shop men', 'iron6' ); ?></a>
			<a class="button button--light" href="<?php echo esc_url( i6t_cat_url( 'women' ) ); ?>"><?php esc_html_e( 'Shop women', 'iron6' ); ?></a>
		</div>
	</div>
</section>

<section class="container-xxl section" aria-labelledby="collections-title">
	<h2 id="collections-title"><?php esc_html_e( 'Collections', 'iron6' ); ?></h2>
	<div class="collections">
		<?php
		foreach ( array( 'men', 'women', 'accessories' ) as $i6t_slug ) :
			$i6t_term = get_term_by( 'slug', $i6t_slug, 'product_cat' );
			if ( ! $i6t_term ) {
				continue;
			}
			$i6t_photo = (int) get_theme_mod( "i6_{$i6t_slug}_image" );
			?>
			<a class="collection<?php echo $i6t_photo ? ' collection--photo' : ''; ?>" href="<?php echo esc_url( get_term_link( $i6t_term ) ); ?>">
				<span class="collection__media">
				<?php
				if ( $i6t_photo ) {
					echo wp_get_attachment_image( $i6t_photo, 'large', false, array( 'sizes' => '(min-width: 768px) 33vw, 100vw' ) );
				} else {
					// Until there is photography, show a product from the collection.
					$i6t_sample = wc_get_products(
						array(
							'category' => array( $i6t_slug ),
							'limit'    => 1,
							'status'   => 'publish',
							'orderby'  => 'price',
							'order'    => 'DESC',
						)
					);
					echo $i6t_sample ? wp_kses_post( $i6t_sample[0]->get_image( 'woocommerce_single', array( 'alt' => '' ) ) ) : '';
				}
				?>
				</span>
				<span class="collection__name"><?php echo esc_html( $i6t_term->name ); ?></span>
			</a>
		<?php endforeach; ?>
	</div>
</section>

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

<?php if ( i6t_home( 'promo_title' ) ) : ?>
<section class="promo">
	<div class="container-xxl promo__row">
		<div><h2><?php echo esc_html( i6t_home( 'promo_title' ) ); ?></h2><p><?php echo esc_html( i6t_home( 'promo_text' ) ); ?></p></div>
		<a class="button button--dark" href="<?php echo esc_url( i6t_home( 'promo_link' ) ); ?>"><?php echo esc_html( i6t_home( 'promo_button' ) ); ?></a>
	</div>
</section>
<?php endif; ?>

<?php if ( i6t_has_sales() ) : ?>
<section class="container-xxl section woocommerce" aria-labelledby="best-title">
	<div class="section__head"><h2 id="best-title"><?php esc_html_e( 'Best sellers', 'iron6' ); ?></h2><a href="<?php echo esc_url( i6t_page_url( 'best-sellers' ) ); ?>"><?php esc_html_e( 'See all best sellers', 'iron6' ); ?></a></div>
	<?php
	i6t_products(
		array(
			'orderby'  => 'meta_value_num',
			'meta_key' => 'total_sales', // phpcs:ignore WordPress.DB.SlowDBQuery
			'order'    => 'DESC',
		)
	);
	?>
</section>
<?php endif; ?>

<?php $i6t_story = (int) get_theme_mod( 'i6_story_image' ); ?>
<section class="story">
	<div class="container-xxl story__row<?php echo $i6t_story ? ' story__row--photo' : ''; ?>">
		<h2><?php echo esc_html( i6t_home( 'story_title' ) ); ?></h2>
		<div>
			<p><?php echo esc_html( i6t_home( 'story_text' ) ); ?></p>
			<a class="button button--ghost" href="<?php echo esc_url( i6t_page_url( 'about' ) ); ?>"><?php esc_html_e( 'About Iron 6', 'iron6' ); ?></a>
		</div>
		<?php echo $i6t_story ? wp_get_attachment_image( $i6t_story, 'large' ) : ''; ?>
	</div>
</section>
<?php
get_footer();
