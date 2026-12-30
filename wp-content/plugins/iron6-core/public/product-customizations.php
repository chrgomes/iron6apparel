<?php
/**
 * Product page and catalogue behaviour: swatches, size guide, shipping tab, SKU generation.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Add buttons beside each variation dropdown. The dropdown stays as the working control and the no-script fallback.
 *
 * @param string $html Dropdown.
 * @param array  $args Arguments.
 */
function i6_variation_swatches( $html, $args ) {
	$taxonomy = $args['attribute'];
	if ( ! $args['product'] instanceof WC_Product || ! taxonomy_exists( $taxonomy ) || is_admin() ) {
		return $html;
	}
	$terms = wc_get_product_terms( $args['product']->get_id(), $taxonomy, array( 'fields' => 'all' ) );
	$out   = '';
	foreach ( $terms as $term ) {
		if ( ! in_array( $term->slug, $args['options'], true ) ) {
			continue;
		}
		$hex  = get_term_meta( $term->term_id, 'i6_hex', true );
		$out .= sprintf(
			'<button type="button" class="i6-swatch%s" data-value="%s" aria-pressed="false"%s>%s<span class="i6-swatch__label">%s</span></button>',
			$hex ? ' i6-swatch--colour' : '',
			esc_attr( $term->slug ),
			$hex ? ' title="' . esc_attr( $term->name ) . '"' : '',
			$hex ? '<span class="i6-swatch__chip" style="background:' . esc_attr( $hex ) . '"></span>' : '',
			esc_html( $term->name )
		);
	}
	return $html . '<div class="i6-swatches" role="group" aria-label="' . esc_attr( wc_attribute_label( $taxonomy ) ) . '" data-attribute="attribute_' . esc_attr( sanitize_title( $taxonomy ) ) . '" hidden>' . $out . '</div>';
}
add_filter( 'woocommerce_dropdown_variation_attribute_options_html', 'i6_variation_swatches', 10, 2 );

/** Swatch script on product pages. */
function i6_product_scripts(): void {
	if ( is_product() ) {
		wp_enqueue_script( 'i6-product', I6_URL . 'assets/js/product.js', array( 'jquery' ), I6_VERSION, true );
	}
}
add_action( 'wp_enqueue_scripts', 'i6_product_scripts' );

/** Size guide link and dialog, for products sold by size. */
function i6_size_guide(): void {
	global $product;
	$page = get_post( (int) i6_setting( 'size_guide_page' ) );
	if ( ! $product instanceof WC_Product || ! $page || 'publish' !== $page->post_status || ! $product->get_attribute( 'pa_size' ) ) {
		return;
	}
	// The link works without scripts; with them it opens the dialog.
	printf( '<p class="i6-size-guide"><a href="%s" data-i6-dialog="i6-size-guide">%s</a></p>', esc_url( get_permalink( $page ) ), esc_html__( 'Size guide', 'iron6-core' ) );
	add_action(
		'wp_footer',
		static function () use ( $page ) {
			echo '<dialog id="i6-size-guide" class="i6-dialog" aria-labelledby="i6-size-guide-title"><div class="i6-dialog__head"><h2 id="i6-size-guide-title">' . esc_html( $page->post_title ) . '</h2><form method="dialog"><button class="i6-dialog__close" aria-label="' . esc_attr__( 'Close', 'iron6-core' ) . '">&times;</button></form></div>';
			echo wp_kses_post( do_shortcode( do_blocks( $page->post_content ) ) ) . '</dialog>';
		}
	);
}
add_action( 'woocommerce_single_product_summary', 'i6_size_guide', 25 );

/**
 * Shipping and returns tab.
 *
 * @param array $tabs Tabs.
 */
function i6_shipping_tab( $tabs ): array {
	$tabs['i6_shipping'] = array(
		'title'    => __( 'Shipping and returns', 'iron6-core' ),
		'priority' => 25,
		'callback' => static function () {
			echo '<h2>' . esc_html__( 'Shipping and returns', 'iron6-core' ) . '</h2>';
			foreach ( array( 'shipping', 'returns' ) as $slug ) {
				$page = get_page_by_path( $slug );
				if ( $page ) {
					$text = 'shipping' === $slug
						? __( 'We ship across Canada. Your cart shows the cost for your address before you pay.', 'iron6-core' )
						/* translators: %d: days. */
						: sprintf( __( 'Unworn items can be returned within %d days of your order being completed.', 'iron6-core' ), (int) i6_setting( 'return_window' ) );
					printf( '<p>%s <a href="%s">%s</a></p>', esc_html( $text ), esc_url( get_permalink( $page ) ), esc_html( $page->post_title ) );
				}
			}
		},
	);
	if ( isset( $tabs['additional_information'] ) ) {
		$tabs['additional_information']['title'] = __( 'Specifications', 'iron6-core' );
	}
	return $tabs;
}
add_filter( 'woocommerce_product_tabs', 'i6_shipping_tab' );

/**
 * Fill in a missing variation SKU from the parent SKU, colour code and size, such as I6-M-TEE-001-BLK-M.
 *
 * @param int $variation_id Variation.
 */
function i6_generate_variation_sku( $variation_id ): void {
	$variation = wc_get_product( $variation_id );
	if ( ! $variation instanceof WC_Product_Variation || $variation->get_sku( 'edit' ) ) {
		return;
	}
	$parent = wc_get_product( $variation->get_parent_id() );
	if ( ! $parent || ! preg_match( '/^I6-[MWA]-[A-Z]{3}-\d{3}$/', (string) $parent->get_sku() ) ) {
		return;
	}
	$parts = array( $parent->get_sku() );
	$attrs = $variation->get_attributes();
	foreach ( array( 'pa_colour', 'pa_size' ) as $taxonomy ) {
		if ( ! array_key_exists( $taxonomy, $attrs ) ) {
			continue;
		}
		$term = get_term_by( 'slug', $attrs[ $taxonomy ], $taxonomy );
		if ( ! $term ) {
			return; // "Any" variations have no single SKU.
		}
		$code    = get_term_meta( $term->term_id, 'i6_code', true );
		$parts[] = $code ? $code : strtoupper( substr( preg_replace( '/[^a-z0-9]/i', '', $term->name ), 0, 3 ) );
	}
	$sku = implode( '-', $parts );
	if ( count( $parts ) > 1 && wc_product_has_unique_sku( $variation_id, $sku ) ) {
		$variation->set_sku( $sku );
		$variation->save();
	}
}

add_action( 'woocommerce_save_product_variation', 'i6_generate_variation_sku', 20 );

/**
 * SKU code and swatch colour on the attribute term screens.
 *
 * @param WP_Term|string $term Term when editing, taxonomy when adding.
 */
function i6_term_fields( $term ): void {
	$editing = $term instanceof WP_Term;
	$fields  = array( 'i6_code' => __( 'SKU code', 'iron6-core' ) );
	if ( 'pa_colour' === ( $editing ? $term->taxonomy : $term ) ) {
		$fields['i6_hex'] = __( 'Swatch colour (such as #D71920)', 'iron6-core' );
	}
	wp_nonce_field( 'i6_term', 'i6_term_nonce' );
	foreach ( $fields as $key => $label ) {
		$value = $editing ? get_term_meta( $term->term_id, $key, true ) : '';
		$input = '<input type="text" maxlength="7" name="' . esc_attr( $key ) . '" id="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '">';
		$label = '<label for="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>';
		// phpcs:ignore WordPress.Security.EscapeOutput -- Escaped above.
		echo $editing ? "<tr class=\"form-field\"><th scope=\"row\">{$label}</th><td>{$input}</td></tr>" : "<div class=\"form-field\">{$label}{$input}</div>";
	}
}

/**
 * Save them.
 *
 * @param int $term_id Term.
 */
function i6_save_term_fields( $term_id ): void {
	if ( ! isset( $_POST['i6_term_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['i6_term_nonce'] ), 'i6_term' ) || ! current_user_can( 'manage_product_terms' ) ) {
		return;
	}
	if ( isset( $_POST['i6_code'] ) ) {
		update_term_meta( $term_id, 'i6_code', strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', sanitize_text_field( wp_unslash( $_POST['i6_code'] ) ) ) ) );
	}
	if ( isset( $_POST['i6_hex'] ) ) {
		update_term_meta( $term_id, 'i6_hex', (string) sanitize_hex_color( sanitize_text_field( wp_unslash( $_POST['i6_hex'] ) ) ) );
	}
}
foreach ( array( 'pa_colour', 'pa_size' ) as $i6_taxonomy ) {
	add_action( "{$i6_taxonomy}_add_form_fields", 'i6_term_fields' );
	add_action( "{$i6_taxonomy}_edit_form_fields", 'i6_term_fields' );
	add_action( "created_{$i6_taxonomy}", 'i6_save_term_fields' );
	add_action( "edited_{$i6_taxonomy}", 'i6_save_term_fields' );
}
