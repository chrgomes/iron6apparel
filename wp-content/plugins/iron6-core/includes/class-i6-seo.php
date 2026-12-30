<?php
/**
 * Descriptions, Open Graph and Organization schema until Rank Math or Yoast is active.
 *
 * WordPress already supplies canonicals and the sitemap, and WooCommerce the Product schema.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * SEO.
 */
class I6_SEO {

	/** Hooks. */
	public static function init(): void {
		add_action( 'wp_head', array( __CLASS__, 'head' ), 2 );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
	}

	/** Has a dedicated SEO plugin taken over? */
	private static function handled(): bool {
		return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' );
	}

	/**
	 * Keep filtered listings out of the index.
	 *
	 * @param array $robots Directives.
	 */
	public static function robots( $robots ): array {
		if ( function_exists( 'is_filtered' ) && is_filtered() ) {
			unset( $robots['max-image-preview'] );
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}

	/** Print the tags. */
	public static function head(): void {
		if ( self::handled() || is_404() ) {
			return;
		}
		$logo_id = (int) get_theme_mod( 'custom_logo' );
		$logo    = $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : '';
		$title   = wp_get_document_title();
		$desc    = get_bloginfo( 'description' );
		$image   = $logo;
		$url     = home_url( '/' );
		$type    = 'website';

		if ( is_singular() ) {
			$post = get_queried_object();
			$url  = (string) wp_get_canonical_url( $post );
			$text = $post->post_excerpt ? $post->post_excerpt : strip_shortcodes( excerpt_remove_blocks( $post->post_content ) );
			$desc = $text && ! is_front_page() ? $text : $desc;
			if ( has_post_thumbnail( $post ) ) {
				$image = get_the_post_thumbnail_url( $post, 'large' );
			}
			$type = is_singular( 'product' ) ? 'product' : 'website';
		} elseif ( is_tax() || is_category() ) {
			$term = get_queried_object();
			$url  = (string) get_term_link( $term );
			$desc = $term->description ? $term->description : $desc;
		} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
			$url = (string) wc_get_page_permalink( 'shop' );
		}

		$desc = wp_html_excerpt( trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $desc ) ) ), 155, '...' );
		if ( $desc ) {
			printf( "<meta name=\"description\" content=\"%s\">\n", esc_attr( $desc ) );
		}
		if ( ( is_tax() || ( function_exists( 'is_shop' ) && is_shop() ) ) && ! is_paged() && ! is_filtered() ) {
			printf( "<link rel=\"canonical\" href=\"%s\">\n", esc_url( $url ) );
		}
		$tags = array(
			'og:site_name'   => get_bloginfo( 'name' ),
			'og:locale'      => get_locale(),
			'og:type'        => $type,
			'og:title'       => $title,
			'og:description' => $desc,
			'og:url'         => $url,
			'og:image'       => $image,
		);
		foreach ( array_filter( $tags ) as $property => $content ) {
			printf( "<meta property=\"%s\" content=\"%s\">\n", esc_attr( $property ), esc_attr( $content ) );
		}
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";

		if ( is_front_page() ) {
			$schema = array_filter(
				array(
					'@context' => 'https://schema.org',
					'@type'    => 'Organization',
					'name'     => get_bloginfo( 'name' ),
					'url'      => home_url( '/' ),
					'logo'     => $logo,
					'sameAs'   => array_values( i6_social_links() ),
				)
			);
			echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ) . "</script>\n";
		}
	}
}
