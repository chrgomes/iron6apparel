<?php
/**
 * Catalogue filters, using WooCommerce's own query parameters. Plain links and a plain form, so they work without scripts.
 *
 * @package Iron6
 */

defined( 'ABSPATH' ) || exit;

// Result count and sorting move into the toolbar.
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
add_action( 'woocommerce_before_shop_loop', 'i6t_catalogue_open', 20 );
add_action( 'woocommerce_after_shop_loop', 'i6t_catalogue_close', 20 );
add_action( 'woocommerce_no_products_found', 'i6t_empty_open', 5 );
add_action( 'woocommerce_no_products_found', 'i6t_catalogue_close', 20 );

/** Are the filters useful on this page? Shortcode grids do not read them. */
function i6t_can_filter(): bool {
	return ( is_shop() || is_product_taxonomy() ) && wc_get_loop_prop( 'is_shortcode' ) !== true;
}

/** Open the two-column catalogue layout. */
function i6t_catalogue_open(): void {
	$filter = i6t_can_filter();
	echo '<div class="catalogue' . ( $filter ? ' catalogue--filters' : '' ) . '">';
	if ( $filter ) {
		i6t_filters();
	}
	echo '<div class="catalogue__main"><div class="catalogue__bar">';
	if ( $filter ) {
		echo '<button class="button button--ghost d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#filters" aria-controls="filters">';
		i6t_icon( 'filter' );
		echo esc_html__( 'Filter', 'iron6' ) . '</button>';
	}
	woocommerce_result_count();
	woocommerce_catalog_ordering();
	echo '</div>';
}

/** Keep the filters visible when nothing matches, so they can be cleared. */
function i6t_empty_open(): void {
	$filter = i6t_can_filter();
	echo '<div class="catalogue' . ( $filter ? ' catalogue--filters' : '' ) . '">';
	if ( $filter ) {
		i6t_filters();
	}
	echo '<div class="catalogue__main">';
	if ( $filter ) {
		echo '<div class="catalogue__bar"><button class="button button--ghost d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#filters" aria-controls="filters">';
		i6t_icon( 'filter' );
		echo esc_html__( 'Filter', 'iron6' ) . '</button></div>';
	}
}

/** Close it. */
function i6t_catalogue_close(): void {
	echo '</div></div>';
}

/** Address of the current listing without filters or page number. */
function i6t_listing_url(): string {
	if ( is_search() ) {
		return add_query_arg(
			array(
				's'         => rawurlencode( get_search_query( false ) ),
				'post_type' => 'product',
			),
			home_url( '/' )
		);
	}
	return is_product_taxonomy() ? (string) get_term_link( get_queried_object() ) : (string) wc_get_page_permalink( 'shop' );
}

/** Filter parameters in use, cleaned. */
function i6t_active_filters(): array {
	$out = array();
	// phpcs:disable WordPress.Security.NonceVerification -- Public, read-only.
	foreach ( array( 'filter_size', 'filter_colour', 'query_type_size', 'query_type_colour', 'min_price', 'max_price', 'orderby' ) as $key ) {
		if ( isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) && '' !== $_GET[ $key ] ) {
			$out[ $key ] = sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
		}
	}
	// phpcs:enable
	return $out;
}

/** Filter panel: a sidebar on large screens, a drawer on small ones. */
function i6t_filters(): void {
	$base   = i6t_listing_url();
	$active = i6t_active_filters();
	$set    = array_diff_key( $active, array( 'orderby' => 1 ) );
	?>
	<aside class="offcanvas-lg offcanvas-start filters" tabindex="-1" id="filters" aria-labelledby="filters-title">
		<div class="offcanvas-header d-lg-none"><h2 id="filters-title"><?php esc_html_e( 'Filter', 'iron6' ); ?></h2><button type="button" class="header-icon" data-bs-dismiss="offcanvas" data-bs-target="#filters" aria-label="<?php esc_attr_e( 'Close', 'iron6' ); ?>"><?php i6t_icon( 'close' ); ?></button></div>
		<div class="offcanvas-body">
			<?php if ( $set ) : ?>
				<p><a class="filters__clear" href="<?php echo esc_url( $base ); ?>"><?php esc_html_e( 'Clear all filters', 'iron6' ); ?></a></p>
			<?php endif; ?>
			<?php i6t_filter_categories(); ?>
			<?php foreach ( array( 'size', 'colour' ) as $slug ) : ?>
				<?php
				$terms = taxonomy_exists( 'pa_' . $slug ) ? get_terms( array( 'taxonomy' => 'pa_' . $slug ) ) : array();
				if ( ! $terms || is_wp_error( $terms ) ) {
					continue;
				}
				$chosen = array_filter( explode( ',', $active[ 'filter_' . $slug ] ?? '' ) );
				?>
				<h3><?php echo esc_html( wc_attribute_label( 'pa_' . $slug ) ); ?></h3>
				<ul class="filters__options filters__options--<?php echo esc_attr( $slug ); ?>">
					<?php
					foreach ( $terms as $term ) :
						$on   = in_array( $term->slug, $chosen, true );
						$next = $on ? array_diff( $chosen, array( $term->slug ) ) : array_merge( $chosen, array( $term->slug ) );
						$args = array_diff_key(
							$active,
							array(
								"filter_{$slug}"     => 1,
								"query_type_{$slug}" => 1,
							)
						);
						if ( $next ) {
							$args[ "filter_{$slug}" ]     = implode( ',', $next );
							$args[ "query_type_{$slug}" ] = 'or';
						}
						$hex = get_term_meta( $term->term_id, 'i6_hex', true );
						?>
						<li><a rel="nofollow" href="<?php echo esc_url( add_query_arg( $args, $base ) ); ?>"<?php echo $on ? ' aria-current="true"' : ''; ?>>
							<?php if ( $hex ) : ?>
								<span class="chip" style="background:<?php echo esc_attr( $hex ); ?>"></span>
							<?php endif; ?>
							<?php echo esc_html( $term->name ); ?>
						</a></li>
					<?php endforeach; ?>
				</ul>
			<?php endforeach; ?>
			<h3><?php esc_html_e( 'Price', 'iron6' ); ?></h3>
			<form class="filters__price" method="get" action="<?php echo esc_url( $base ); ?>">
				<label><span class="visually-hidden"><?php esc_html_e( 'Lowest price', 'iron6' ); ?></span><input type="number" min="0" inputmode="numeric" name="min_price" placeholder="$ min" value="<?php echo esc_attr( $active['min_price'] ?? '' ); ?>"></label>
				<label><span class="visually-hidden"><?php esc_html_e( 'Highest price', 'iron6' ); ?></span><input type="number" min="0" inputmode="numeric" name="max_price" placeholder="$ max" value="<?php echo esc_attr( $active['max_price'] ?? '' ); ?>"></label>
				<?php
				$keep = array_diff_key(
					$active,
					array(
						'min_price' => 1,
						'max_price' => 1,
					)
				);
				if ( is_search() ) {
					$keep += array(
						's'         => get_search_query( false ),
						'post_type' => 'product',
					);
				}
				foreach ( $keep as $key => $value ) {
					printf( '<input type="hidden" name="%s" value="%s">', esc_attr( $key ), esc_attr( $value ) );
				}
				?>
				<button class="button"><?php esc_html_e( 'Apply', 'iron6' ); ?></button>
			</form>
		</div>
	</aside>
	<?php
}

/** Category links: siblings and children of the current category. */
function i6t_filter_categories(): void {
	$current = is_product_category() ? get_queried_object() : null;
	$parent  = $current ? ( $current->parent ? $current->parent : $current->term_id ) : 0;
	$terms   = get_terms(
		array(
			'taxonomy' => 'product_cat',
			'parent'   => $parent,
			'exclude'  => array( (int) get_option( 'default_product_cat' ) ), // phpcs:ignore WordPressVIPMinimum
		)
	);
	if ( ! $terms || is_wp_error( $terms ) ) {
		return;
	}
	echo '<h3>' . esc_html__( 'Category', 'iron6' ) . '</h3><ul class="filters__cats">';
	if ( $parent ) {
		$top = get_term( $parent, 'product_cat' );
		/* translators: %s: collection name. */
		printf( '<li><a href="%s"%s>%s</a></li>', esc_url( get_term_link( $top ) ), $current->term_id === $parent ? ' aria-current="page"' : '', esc_html( sprintf( __( 'All %s', 'iron6' ), $top->name ) ) );
	}
	foreach ( $terms as $term ) {
		printf( '<li><a href="%s"%s>%s</a></li>', esc_url( get_term_link( $term ) ), $current && $current->term_id === $term->term_id ? ' aria-current="page"' : '', esc_html( $term->name ) );
	}
	echo '</ul>';
}
