<?php
/**
 * Theme supports, menus, assets and small helpers.
 *
 * @package Iron6
 */

defined( 'ABSPATH' ) || exit;

/** Supports and menu locations. */
function i6t_setup(): void {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	// Flexible sizes, so WordPress offers the complete logo without a forced crop.
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 1024,
			'width'       => 1024,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width' => 600,
			'single_image_width'    => 1000,
			'product_grid'          => array(
				'default_rows'    => 4,
				'default_columns' => 3,
			),
		)
	);
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );
	register_nav_menus(
		array(
			'primary'        => __( 'Main navigation', 'iron6' ),
			'footer_shop'    => __( 'Footer: Shop', 'iron6' ),
			'footer_help'    => __( 'Footer: Help', 'iron6' ),
			'footer_company' => __( 'Footer: Company', 'iron6' ),
		)
	);
}
add_action( 'after_setup_theme', 'i6t_setup' );

/** Styles and scripts. */
function i6t_assets(): void {
	$dir = get_template_directory();
	wp_enqueue_style( 'iron6', get_template_directory_uri() . '/assets/css/theme.css', array(), (string) filemtime( $dir . '/assets/css/theme.css' ) );
	wp_enqueue_script(
		'iron6',
		get_template_directory_uri() . '/assets/js/theme.js',
		array(),
		(string) filemtime( $dir . '/assets/js/theme.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	if ( class_exists( 'WooCommerce' ) && ! is_cart() && ! is_checkout() ) {
		wp_enqueue_script( 'wc-cart-fragments' );
	}
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'i6t_assets' );

/** Fetch both fonts early to avoid a flash of fallback text. */
function i6t_preload(): void {
	foreach ( array( 'oswald-latin-wght-normal', 'inter-latin-wght-normal' ) as $font ) {
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_template_directory_uri() . "/assets/fonts/{$font}.woff2" ) );
	}
	echo '<meta name="theme-color" content="#0D1114">' . "\n";
}
add_action( 'wp_head', 'i6t_preload', 1 );

// Emoji are drawn by the visitor's device, so skip the script and images from wordpress.org.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
add_filter( 'emoji_svg_url', '__return_false' );

/** Convert generated sizes of new uploads to WebP. The original upload is kept, and the logo stays in its own format. */
add_filter(
	'image_editor_output_format',
	static function ( $formats, $filename ) {
		if ( ! str_contains( (string) $filename, 'iron6-logo' ) ) {
			$formats['image/jpeg'] = 'image/webp';
			$formats['image/png']  = 'image/webp';
		}
		return $formats;
	},
	10,
	2
);

/**
 * The complete logo, linked home. It is only ever resized.
 *
 * @param int  $size  Displayed width and height in pixels.
 * @param bool $eager Load immediately.
 */
function i6t_logo( int $size, bool $eager = false ): void {
	$id = (int) get_theme_mod( 'custom_logo' );
	echo '<a class="site-logo" href="' . esc_url( home_url( '/' ) ) . '" rel="home">';
	if ( $id ) {
		echo wp_get_attachment_image(
			$id,
			'medium',
			false,
			array(
				'alt'           => get_bloginfo( 'name' ),
				'sizes'         => $size . 'px',
				'loading'       => $eager ? 'eager' : 'lazy',
				'fetchpriority' => $eager ? 'high' : 'auto',
			)
		);
	} else {
		echo '<span class="site-logo__text">' . esc_html( get_bloginfo( 'name' ) ) . '</span>';
	}
	echo '</a>';
}

/**
 * Inline icon.
 *
 * @param string $name Icon.
 */
function i6t_icon( string $name ): void {
	$paths = array(
		'search' => '<circle cx="11" cy="11" r="7"/><path d="m16.5 16.5 5 5"/>',
		'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21c.8-4 4-6 8-6s7.2 2 8 6"/>',
		'cart'   => '<path d="M5 8h14l1 13H4L5 8Z"/><path d="M8.5 10V7a3.5 3.5 0 0 1 7 0v3"/>',
		'menu'   => '<path d="M3 6h18M3 12h18M3 18h18"/>',
		'close'  => '<path d="m5 5 14 14M19 5 5 19"/>',
		'chev'   => '<path d="m6 9 6 6 6-6"/>',
		'filter' => '<path d="M4 7h16M7 12h10M10 17h4"/>',
	);
	// phpcs:ignore WordPress.Security.EscapeOutput -- Fixed markup.
	echo '<svg class="icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="square" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/**
 * URL of a page by slug, or empty.
 *
 * @param string $slug Slug.
 */
function i6t_page_url( string $slug ): string {
	$page = get_page_by_path( $slug );
	return $page && 'publish' === $page->post_status ? (string) get_permalink( $page ) : '';
}

/**
 * URL of a product category by slug, or the shop.
 *
 * @param string $slug Slug.
 */
function i6t_cat_url( string $slug ): string {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	return $term ? (string) get_term_link( $term ) : (string) wc_get_page_permalink( 'shop' );
}
