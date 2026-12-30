<?php
/**
 * WooCommerce presentation. Uses hooks rather than template overrides, so WooCommerce updates do not leave stale copies.
 *
 * @package Iron6
 */

defined( 'ABSPATH' ) || exit;

// The theme styles every store page itself.
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

// Page wrappers and sidebar.
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
add_action(
	'woocommerce_before_main_content',
	static function () {
		echo '<div class="container-xxl page-body">';
	},
	10
);
add_action(
	'woocommerce_after_main_content',
	static function () {
		echo '</div>';
	},
	10
);
add_filter(
	'woocommerce_breadcrumb_defaults',
	static function ( $args ) {
		$args['delimiter']   = '<span aria-hidden="true"> / </span>';
		$args['wrap_before'] = '<nav class="woocommerce-breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'iron6' ) . '">';
		return $args;
	}
);

// Product cards: image tile, then name and price, then the button, all valid inside one list item.
remove_action( 'woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10 );
remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5 );
remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10 );
remove_action( 'woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10 );
add_action( 'woocommerce_before_shop_loop_item_title', 'i6t_card_image' );
add_action( 'woocommerce_shop_loop_item_title', 'i6t_card_title' );
add_action( 'woocommerce_after_shop_loop_item_title', 'i6t_card_colours', 15 );

/** Card image with a sale or sold-out label. */
function i6t_card_image(): void {
	global $product;
	echo '<div class="card-media">';
	echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail', array( 'sizes' => '(min-width: 992px) 25vw, 50vw' ) ) );
	if ( ! $product->is_in_stock() ) {
		echo '<span class="flag flag--out">' . esc_html__( 'Sold out', 'iron6' ) . '</span>';
	} elseif ( $product->is_on_sale() ) {
		echo '<span class="flag">' . esc_html__( 'Sale', 'iron6' ) . '</span>';
	}
	echo '</div>';
}

/** Title link, stretched over the card. */
function i6t_card_title(): void {
	printf( '<h2 class="woocommerce-loop-product__title"><a href="%s">%s</a></h2>', esc_url( get_permalink() ), esc_html( get_the_title() ) );
}

/** Number of colours. */
function i6t_card_colours(): void {
	global $product;
	$count = count( wc_get_product_terms( $product->get_id(), 'pa_colour', array( 'fields' => 'ids' ) ) );
	if ( $count > 1 ) {
		/* translators: %d: number of colours. */
		echo '<p class="card-colours">' . esc_html( sprintf( __( '%d colours', 'iron6' ), $count ) ) . '</p>';
	}
}

// Product page: title and price first, rating after, sale flag inside the summary.
remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
add_action( 'woocommerce_single_product_summary', 'woocommerce_show_product_sale_flash', 3 );
add_filter(
	'woocommerce_sale_flash',
	static fn() => '<span class="flag flag--inline">' . esc_html__( 'Sale', 'iron6' ) . '</span>'
);
add_filter(
	'woocommerce_output_related_products_args',
	static function ( $args ) {
		$args['posts_per_page'] = 4;
		$args['columns']        = 4;
		return $args;
	}
);
add_filter(
	'woocommerce_upsell_display_args',
	static function ( $args ) {
		$args['posts_per_page'] = 4;
		$args['columns']        = 4;
		return $args;
	}
);
add_filter( 'woocommerce_cross_sells_columns', static fn() => 4 );
add_filter( 'woocommerce_cross_sells_total', static fn() => 4 );
remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display' );
add_action( 'woocommerce_after_cart', 'woocommerce_cross_sell_display' );

// Nothing in the catalogue is a download.
add_filter(
	'woocommerce_account_menu_items',
	static function ( $items ) {
		unset( $items['downloads'] );
		return $items;
	}
);

/** Header cart link, refreshed by cart fragments. */
function i6t_cart_link(): void {
	$count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	echo '<a class="header-icon cart-link" href="' . esc_url( wc_get_cart_url() ) . '" data-bs-toggle="offcanvas" data-bs-target="#mini-cart" aria-label="' . esc_attr(
		/* translators: %d: number of items. */
		sprintf( _n( 'Cart, %d item', 'Cart, %d items', $count, 'iron6' ), $count )
	) . '">';
	i6t_icon( 'cart' );
	echo $count ? '<span class="cart-count" aria-hidden="true">' . (int) $count . '</span>' : '';
	echo '</a>';
}
add_filter(
	'woocommerce_add_to_cart_fragments',
	static function ( $fragments ) {
		ob_start();
		i6t_cart_link();
		$fragments['a.cart-link'] = ob_get_clean();
		return $fragments;
	}
);

/**
 * Plain product grid for the homepage.
 *
 * @param array $args  wc_get_products() arguments.
 */
function i6t_products( array $args ): void {
	$products = wc_get_products(
		$args + array(
			'status'       => 'publish',
			'visibility'   => 'catalog',
			'limit'        => 4,
			'stock_status' => 'instock',
		)
	);
	if ( ! $products ) {
		return;
	}
	wc_setup_loop( array( 'columns' => 4 ) );
	woocommerce_product_loop_start();
	foreach ( $products as $product ) {
		$GLOBALS['post'] = get_post( $product->get_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		setup_postdata( $GLOBALS['post'] );
		wc_get_template_part( 'content', 'product' );
	}
	woocommerce_product_loop_end();
	wc_reset_loop();
	wp_reset_postdata();
}

/** Best sellers come from recorded sales, so the homepage section waits for the first ones. */
function i6t_has_sales(): bool {
	$top = wc_get_products(
		array(
			'limit'    => 1,
			'orderby'  => 'meta_value_num',
			'meta_key' => 'total_sales', // phpcs:ignore WordPress.DB.SlowDBQuery
			'order'    => 'DESC',
			'status'   => 'publish',
		)
	);
	return $top && $top[0]->get_total_sales() > 0;
}
