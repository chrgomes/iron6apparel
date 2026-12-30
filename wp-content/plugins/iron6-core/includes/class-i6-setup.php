<?php
/**
 * Repeatable store setup: settings, taxes, shipping, pages, menus, attributes, categories and sample products.
 *
 * Runs in small steps so it finishes on shared hosting. Every step skips what already exists.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Setup.
 */
class I6_Setup {

	/** Colour name => SKU code, swatch hex. */
	const COLOURS = array(
		'Black'    => array( 'BLK', '#15181b' ),
		'Charcoal' => array( 'CHR', '#4a4f55' ),
		'Grey'     => array( 'GRY', '#a3a8ad' ),
		'White'    => array( 'WHT', '#ffffff' ),
		'Red'      => array( 'RED', '#d71920' ),
	);

	const SIZES = array( 'XS', 'S', 'M', 'L', 'XL', 'XXL' );

	/** Hooks. */
	public static function init(): void {
		add_action( 'wp_ajax_i6_setup', array( __CLASS__, 'ajax' ) );
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			WP_CLI::add_command( 'iron6', 'I6_Setup_CLI' );
		}
	}

	/** Steps for the store itself. */
	public static function store_steps(): array {
		return array(
			'settings'   => __( 'Store settings', 'iron6-core' ),
			'taxes'      => __( 'Canadian tax rates', 'iron6-core' ),
			'shipping'   => __( 'Shipping zones', 'iron6-core' ),
			'categories' => __( 'Categories, sizes and colours', 'iron6-core' ),
			'pages'      => __( 'Pages', 'iron6-core' ),
			'menus'      => __( 'Menus and logo', 'iron6-core' ),
		);
	}

	/** Sample catalogue. */
	public static function catalogue(): array {
		return require I6_DIR . 'demo/catalogue.php';
	}

	/** Run one step from the settings screen. */
	public static function ajax(): void {
		check_ajax_referer( 'i6_setup' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		$step = sanitize_key( wp_unslash( $_POST['step'] ?? '' ) );
		$arg  = absint( $_POST['arg'] ?? 0 );
		if ( isset( self::store_steps()[ $step ] ) ) {
			$taxes = isset( $_POST['taxes'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['taxes'] ) ) : array();
			'taxes' === $step ? self::taxes( $taxes ) : self::$step();
		} elseif ( 'product' === $step && isset( self::catalogue()[ $arg ] ) ) {
			self::product( self::catalogue()[ $arg ], $arg );
		} elseif ( 'remove' === $step ) {
			wp_send_json_success( array( 'left' => self::remove_samples( 3 ) ) );
		} else {
			wp_send_json_error( null, 400 );
		}
		I6_Audit::log( 'setup', 'store', $arg, "Setup step: {$step}" );
		wp_send_json_success();
	}

	/** Core WooCommerce options. */
	public static function settings(): void {
		// Until launch, hide the whole site rather than only the shop pages. A live store is left alone.
		if ( 'yes' === get_option( 'woocommerce_coming_soon' ) ) {
			update_option( 'woocommerce_store_pages_only', 'no' );
		}
		$options = array(
			'woocommerce_currency'                         => 'CAD',
			'woocommerce_default_country'                  => 'CA:ON',
			'woocommerce_allowed_countries'                => 'specific',
			'woocommerce_specific_allowed_countries'       => array( 'CA' ),
			'woocommerce_ship_to_countries'                => '',
			'woocommerce_default_customer_address'         => 'base',
			'woocommerce_weight_unit'                      => 'kg',
			'woocommerce_dimension_unit'                   => 'cm',
			'woocommerce_price_num_decimals'               => '2',
			'woocommerce_enable_coupons'                   => 'yes',
			'woocommerce_enable_guest_checkout'            => 'yes',
			'woocommerce_enable_checkout_login_reminder'   => 'yes',
			'woocommerce_enable_signup_and_login_from_checkout' => 'yes',
			'woocommerce_enable_myaccount_registration'    => 'yes',
			'woocommerce_registration_generate_password'   => 'yes',
			'woocommerce_registration_generate_username'   => 'yes',
			'woocommerce_manage_stock'                     => 'yes',
			'woocommerce_hold_stock_minutes'               => '60',
			'woocommerce_notify_low_stock'                 => 'yes',
			'woocommerce_notify_no_stock'                  => 'yes',
			'woocommerce_notify_low_stock_amount'          => '5',
			'woocommerce_notify_no_stock_amount'           => '0',
			'woocommerce_hide_out_of_stock_items'          => 'no',
			'woocommerce_enable_reviews'                   => 'yes',
			'woocommerce_review_rating_required'           => 'yes',
			'woocommerce_review_rating_verification_required' => 'yes',
			'woocommerce_review_rating_verification_label' => 'yes',
			'woocommerce_attribute_lookup_enabled'         => 'yes',
			'woocommerce_default_catalog_orderby'          => 'date',
			// Update reports as orders come in, not on WooCommerce's delayed schedule.
			'woocommerce_analytics_scheduled_import'       => 'no',
			'woocommerce_analytics_enabled'                => 'yes',
			'woocommerce_custom_orders_table_enabled'      => 'yes',
			'woocommerce_feature_fulfillments_enabled'     => 'yes',
			'woocommerce_enable_shipping_calc'             => 'yes',
			'woocommerce_calc_taxes'                       => 'yes',
			'woocommerce_prices_include_tax'               => 'no',
			'woocommerce_tax_based_on'                     => 'shipping',
			'woocommerce_shipping_tax_class'               => 'inherit',
			'woocommerce_tax_display_shop'                 => 'excl',
			'woocommerce_tax_display_cart'                 => 'excl',
			'woocommerce_tax_total_display'                => 'itemized',
			'woocommerce_email_base_color'                 => '#D71920',
			'woocommerce_email_background_color'           => '#0D1114',
			'woocommerce_email_body_background_color'      => '#FFFFFF',
			'woocommerce_email_text_color'                 => '#33383D',
			'woocommerce_email_footer_text_color'          => '#C9CDD1',
			'woocommerce_email_from_name'                  => 'Iron 6 Apparel',
			'blogname'                                     => 'Iron 6 Apparel',
			'blogdescription'                              => 'Built for strength. Driven by discipline.',
			'default_comment_status'                       => 'closed',
			'timezone_string'                              => 'America/Toronto',
			'permalink_structure'                          => '/%postname%/',
		);
		foreach ( $options as $name => $value ) {
			update_option( $name, $value );
		}
		$links                  = (array) get_option( 'woocommerce_permalinks', array() );
		$links['product_base']  = '/product';
		$links['category_base'] = 'collection';
		update_option( 'woocommerce_permalinks', $links );
		update_option( 'rewrite_rules', '' );
	}

	/** Statutory rates. Rows are: province, rate, name, priority, taxes shipping, registration key. */
	public static function tax_table(): array {
		$rows = array(
			array( 'ON', '13.0000', 'HST', 'gst' ),
			array( 'NS', '14.0000', 'HST', 'gst' ),
			array( 'NB', '15.0000', 'HST', 'gst' ),
			array( 'NL', '15.0000', 'HST', 'gst' ),
			array( 'PE', '15.0000', 'HST', 'gst' ),
		);
		foreach ( array( 'AB', 'BC', 'MB', 'NT', 'NU', 'QC', 'SK', 'YT' ) as $province ) {
			$rows[] = array( $province, '5.0000', 'GST', 'gst' );
		}
		return array_merge(
			$rows,
			array(
				array( 'BC', '7.0000', 'PST', 'bc' ),
				array( 'SK', '6.0000', 'PST', 'sk' ),
				array( 'MB', '7.0000', 'RST', 'mb' ),
				array( 'QC', '9.9750', 'QST', 'qc' ),
			)
		);
	}

	/**
	 * Add rates for the taxes the business is registered to collect.
	 *
	 * @param string[] $registered gst, bc, sk, mb, qc.
	 */
	public static function taxes( array $registered = array( 'gst' ) ): void {
		global $wpdb;
		foreach ( self::tax_table() as $i => $row ) {
			list( $state, $rate, $name, $key ) = $row;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT tax_rate_id FROM {$wpdb->prefix}woocommerce_tax_rates WHERE tax_rate_country = 'CA' AND tax_rate_state = %s AND tax_rate_name = %s", $state, $name ) );
			$wanted = in_array( $key, $registered, true );
			if ( $wanted && ! $exists ) {
				WC_Tax::_insert_tax_rate(
					array(
						'tax_rate_country'  => 'CA',
						'tax_rate_state'    => $state,
						'tax_rate'          => $rate,
						'tax_rate_name'     => $name,
						// Provincial taxes use a second priority so they add to GST rather than replace it.
						'tax_rate_priority' => 'gst' === $key ? 1 : 2,
						'tax_rate_compound' => 0,
						'tax_rate_shipping' => 1,
						'tax_rate_order'    => $i,
						'tax_rate_class'    => '',
					)
				);
			} elseif ( ! $wanted && $exists ) {
				WC_Tax::_delete_tax_rate( $exists );
			}
		}
	}

	/** Zones by region. Amounts are starting points for the owner to confirm. */
	public static function shipping(): void {
		$existing = wp_list_pluck( WC_Shipping_Zones::get_zones(), 'zone_name' );
		$zones    = array(
			'Ontario'              => array( array( 'ON' ), '12.00', '150' ),
			'Quebec'               => array( array( 'QC' ), '13.00', '150' ),
			'Western Canada'       => array( array( 'MB', 'SK', 'AB', 'BC' ), '17.00', '150' ),
			'Atlantic Canada'      => array( array( 'NB', 'NS', 'PE', 'NL' ), '17.00', '150' ),
			'Northern Territories' => array( array( 'YT', 'NT', 'NU' ), '32.00', '300' ),
		);
		$order    = 0;
		foreach ( $zones as $name => $spec ) {
			++$order;
			if ( in_array( $name, $existing, true ) ) {
				continue;
			}
			$zone = new WC_Shipping_Zone();
			$zone->set_zone_name( $name );
			$zone->set_zone_order( $order );
			foreach ( $spec[0] as $province ) {
				$zone->add_location( 'CA:' . $province, 'state' );
			}
			$zone->save();
			$flat = $zone->add_shipping_method( 'flat_rate' );
			update_option(
				"woocommerce_flat_rate_{$flat}_settings",
				array(
					'title'      => 'Standard shipping',
					'tax_status' => 'taxable',
					'cost'       => $spec[1],
				)
			);
			$free = $zone->add_shipping_method( 'free_shipping' );
			update_option(
				"woocommerce_free_shipping_{$free}_settings",
				array(
					'title'            => 'Free shipping',
					'requires'         => 'min_amount',
					'min_amount'       => $spec[2],
					'ignore_discounts' => 'no',
				)
			);
		}
		WC_Cache_Helper::get_transient_version( 'shipping', true );
	}

	/** Category tree, attributes and terms. */
	public static function categories(): void {
		$tree = array(
			'Men'         => array(
				'men',
				'Training shirts, shorts, layers and pants for men who train with intent.',
				array(
					'Training Shirts'    => 'men-training-shirts',
					'Compression Shirts' => 'men-compression-shirts',
					'Tank Tops'          => 'men-tank-tops',
					'Gym Shorts'         => 'men-gym-shorts',
					'Joggers'            => 'men-joggers',
					'Hoodies'            => 'men-hoodies',
					'Training Pants'     => 'men-training-pants',
				),
			),
			'Women'       => array(
				'women',
				'Sports bras, leggings, tops and layers for women who train with intent.',
				array(
					'Sports Bras'      => 'women-sports-bras',
					'Leggings'         => 'women-leggings',
					'Compression Tops' => 'women-compression-tops',
					'Training Shorts'  => 'women-training-shorts',
					'Tank Tops'        => 'women-tank-tops',
					'Crop Tops'        => 'women-crop-tops',
					'Hoodies'          => 'women-hoodies',
				),
			),
			'Accessories' => array(
				'accessories',
				'Bags, bottles, belts and the small things a session depends on.',
				array(
					'Gym Bags'             => 'gym-bags',
					'Shaker Bottles'       => 'shaker-bottles',
					'Athletic Socks'       => 'athletic-socks',
					'Training Accessories' => 'training-accessories',
					'Caps'                 => 'caps',
				),
			),
		);
		$pos  = 0;
		foreach ( $tree as $name => $spec ) {
			$parent = self::term( $name, 'product_cat', $spec[0], 0, $spec[1] );
			update_term_meta( $parent, 'order', ++$pos );
			foreach ( $spec[2] as $child => $slug ) {
				update_term_meta( self::term( $child, 'product_cat', $slug, $parent ), 'order', ++$pos );
			}
		}

		foreach ( array(
			'size'   => 'Size',
			'colour' => 'Colour',
		) as $slug => $label ) {
			if ( ! taxonomy_exists( 'pa_' . $slug ) ) {
				if ( ! wc_attribute_taxonomy_id_by_name( $slug ) ) {
					wc_create_attribute(
						array(
							'name'         => $label,
							'slug'         => $slug,
							'order_by'     => 'menu_order',
							'has_archives' => false,
						)
					);
				}
				// Usable in this request; WooCommerce registers it itself from the next one.
				register_taxonomy( 'pa_' . $slug, array( 'product' ), array( 'hierarchical' => false ) );
			}
		}
		foreach ( self::SIZES as $i => $size ) {
			$id = self::term( $size, 'pa_size', strtolower( $size ) );
			update_term_meta( $id, 'order', $i );
			update_term_meta( $id, 'i6_code', $size );
		}
		$i = 0;
		foreach ( self::COLOURS as $colour => $spec ) {
			$id = self::term( $colour, 'pa_colour', strtolower( $colour ) );
			update_term_meta( $id, 'order', $i++ );
			update_term_meta( $id, 'i6_code', $spec[0] );
			update_term_meta( $id, 'i6_hex', $spec[1] );
		}
		delete_transient( 'wc_attribute_taxonomies' );
	}

	/**
	 * Find or create a term.
	 *
	 * @param string $name     Name.
	 * @param string $taxonomy Taxonomy.
	 * @param string $slug     Slug.
	 * @param int    $parent   Parent.
	 * @param string $desc     Description.
	 */
	private static function term( string $name, string $taxonomy, string $slug, int $parent = 0, string $desc = '' ): int {
		$term = get_term_by( 'slug', $slug, $taxonomy );
		if ( $term ) {
			return $term->term_id;
		}
		$made = wp_insert_term(
			$name,
			$taxonomy,
			array(
				'slug'        => $slug,
				'parent'      => $parent,
				'description' => $desc,
			)
		);
		return is_wp_error( $made ) ? 0 : (int) $made['term_id'];
	}

	/** Create any missing pages from templates in demo/pages. */
	public static function pages(): void {
		$pages = array(
			'home'           => 'Home',
			'new-arrivals'   => 'New Arrivals',
			'best-sellers'   => 'Best Sellers',
			'sale'           => 'Sale',
			'about'          => 'About Iron 6',
			'contact'        => 'Contact',
			'faq'            => 'FAQ',
			'shipping'       => 'Shipping Information',
			'returns'        => 'Returns and Exchanges',
			'size-guide'     => 'Size Guide',
			'order-tracking' => 'Order Tracking',
			'privacy-policy' => 'Privacy Policy',
			'terms'          => 'Terms and Conditions',
		);
		$ids   = array();
		foreach ( $pages as $slug => $title ) {
			$page = get_page_by_path( $slug );
			// WordPress ships an unpublished stock privacy page under this slug.
			if ( $page && ( 'publish' === $page->post_status || 'privacy-policy' !== $slug ) ) {
				$ids[ $slug ] = $page->ID;
				continue;
			}
			$file         = I6_DIR . "demo/pages/{$slug}.html";
			$ids[ $slug ] = wp_insert_post(
				array(
					'ID'           => $page ? $page->ID : 0,
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $title,
					'post_name'    => $slug,
					'post_content' => file_exists( $file ) ? file_get_contents( $file ) : '', // phpcs:ignore WordPress.WP.AlternativeFunctions
				)
			);
		}
		WC_Install::create_pages();
		// Classic cart and checkout: server-rendered, themeable, and supported by the Stripe and PayPal extensions.
		foreach ( array( 'cart', 'checkout' ) as $key ) {
			$page = get_post( wc_get_page_id( $key ) );
			if ( $page && str_contains( $page->post_content, 'wp:woocommerce/' . $key ) ) {
				wp_update_post(
					array(
						'ID'           => $page->ID,
						'post_content' => "<!-- wp:shortcode -->[woocommerce_{$key}]<!-- /wp:shortcode -->",
					)
				);
			}
		}
		if ( 'page' !== get_option( 'show_on_front' ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $ids['home'] );
		}
		update_option( 'wp_page_for_privacy_policy', $ids['privacy-policy'] );
		update_option( 'woocommerce_terms_page_id', $ids['terms'] );
		$settings = (array) get_option( 'i6_settings', array() );
		if ( empty( $settings['size_guide_page'] ) ) {
			$settings['size_guide_page'] = $ids['size-guide'];
			update_option( 'i6_settings', $settings );
		}
	}

	/** Navigation menus, and the supplied logo as the site logo and icon. */
	public static function menus(): void {
		$locations = (array) get_theme_mod( 'nav_menu_locations', array() );
		if ( empty( $locations['primary'] ) ) {
			$menu = self::menu( 'Main navigation' );
			foreach ( array( 'men', 'women', 'accessories' ) as $slug ) {
				$term = get_term_by( 'slug', $slug, 'product_cat' );
				if ( ! $term ) {
					continue;
				}
				$parent = self::menu_term( $menu, $term );
				foreach ( get_terms(
					array(
						'taxonomy'   => 'product_cat',
						'parent'     => $term->term_id,
						'hide_empty' => false,
					)
				) as $child ) {
					self::menu_term( $menu, $child, $parent );
				}
			}
			foreach ( array( 'new-arrivals', 'best-sellers', 'sale' ) as $slug ) {
				self::menu_page( $menu, get_page_by_path( $slug ) );
			}
			$locations['primary'] = $menu;
		}
		if ( empty( $locations['footer_shop'] ) ) {
			$menu = self::menu( 'Footer: Shop' );
			foreach ( array( 'men', 'women', 'accessories' ) as $slug ) {
				$term = get_term_by( 'slug', $slug, 'product_cat' );
				if ( $term ) {
					self::menu_term( $menu, $term );
				}
			}
			foreach ( array( 'new-arrivals', 'best-sellers', 'sale' ) as $slug ) {
				self::menu_page( $menu, get_page_by_path( $slug ) );
			}
			$locations['footer_shop'] = $menu;
		}
		if ( empty( $locations['footer_help'] ) ) {
			$menu = self::menu( 'Footer: Help' );
			foreach ( array( 'order-tracking', 'shipping', 'returns', 'size-guide', 'faq', 'contact' ) as $slug ) {
				self::menu_page( $menu, get_page_by_path( $slug ) );
			}
			$locations['footer_help'] = $menu;
		}
		if ( empty( $locations['footer_company'] ) ) {
			$menu = self::menu( 'Footer: Company' );
			foreach ( array( 'about', 'privacy-policy', 'terms' ) as $slug ) {
				self::menu_page( $menu, get_page_by_path( $slug ) );
			}
			$locations['footer_company'] = $menu;
		}
		set_theme_mod( 'nav_menu_locations', $locations );

		$logo = get_template_directory() . '/assets/images/iron6-logo.png';
		if ( ! get_theme_mod( 'custom_logo' ) && file_exists( $logo ) ) {
			$id = self::attach( $logo, 'Iron 6 Apparel' );
			if ( $id ) {
				set_theme_mod( 'custom_logo', $id );
				update_option( 'site_icon', $id );
				update_option( 'woocommerce_email_header_image', wp_get_attachment_image_url( $id, 'medium' ) );
				update_option( 'woocommerce_email_header_image_width', '160' );
			}
		}
	}

	/**
	 * Create an empty menu, or return the existing one.
	 *
	 * @param string $name Name.
	 */
	private static function menu( string $name ): int {
		$menu = wp_get_nav_menu_object( $name );
		return $menu ? $menu->term_id : (int) wp_create_nav_menu( $name );
	}

	/**
	 * Add a category to a menu.
	 *
	 * @param int     $menu   Menu.
	 * @param WP_Term $term   Category.
	 * @param int     $parent Parent item.
	 */
	private static function menu_term( int $menu, WP_Term $term, int $parent = 0 ): int {
		return (int) wp_update_nav_menu_item(
			$menu,
			0,
			array(
				'menu-item-type'      => 'taxonomy',
				'menu-item-object'    => 'product_cat',
				'menu-item-object-id' => $term->term_id,
				'menu-item-title'     => $term->name,
				'menu-item-parent-id' => $parent,
				'menu-item-status'    => 'publish',
			)
		);
	}

	/**
	 * Add a page to a menu.
	 *
	 * @param int          $menu Menu.
	 * @param WP_Post|null $page Page.
	 */
	private static function menu_page( int $menu, ?WP_Post $page ): void {
		if ( $page ) {
			wp_update_nav_menu_item(
				$menu,
				0,
				array(
					'menu-item-type'      => 'post_type',
					'menu-item-object'    => 'page',
					'menu-item-object-id' => $page->ID,
					'menu-item-title'     => $page->post_title,
					'menu-item-status'    => 'publish',
				)
			);
		}
	}

	/**
	 * Copy a bundled file into the media library once.
	 *
	 * @param string $file Path.
	 * @param string $alt  Alternative text.
	 */
	private static function attach( string $file, string $alt ): int {
		$found = get_posts(
			array(
				'post_type'   => 'attachment',
				'post_status' => 'inherit',
				'meta_key'    => '_i6_source', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'  => basename( $file ), // phpcs:ignore WordPress.DB.SlowDBQuery
				'fields'      => 'ids',
				'numberposts' => 1,
			)
		);
		if ( $found ) {
			return (int) $found[0];
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$tmp = wp_tempnam( basename( $file ) );
		copy( $file, $tmp );
		$id = media_handle_sideload(
			array(
				'name'     => basename( $file ),
				'tmp_name' => $tmp,
			),
			0,
			$alt
		);
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tmp );
			return 0;
		}
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
		update_post_meta( $id, '_i6_source', basename( $file ) );
		return (int) $id;
	}

	/**
	 * Create one sample product with its variations.
	 *
	 * @param array $spec  Catalogue row.
	 * @param int   $index Position, used to spread creation dates and stock so collections are mixed.
	 */
	public static function product( array $spec, int $index ): int {
		list( $stem, $name, $cat, $price, $sale, $colours, $sizes, $weight, $image, $copy ) = $spec;
		if ( wc_get_product_id_by_sku( $stem ) ) {
			return wc_get_product_id_by_sku( $stem );
		}
		$term   = get_term_by( 'slug', $cat, 'product_cat' );
		$images = array();
		foreach ( $colours as $colour ) {
			$images[ $colour ] = self::attach( I6_DIR . 'demo/images/' . $image . '-' . strtolower( $colour ) . '.webp', $name . ', ' . strtolower( $colour ) );
		}

		$attributes = array();
		foreach ( array_filter(
			array(
				'pa_colour' => $colours,
				'pa_size'   => $sizes,
			)
		) as $taxonomy => $values ) {
			$attribute = new WC_Product_Attribute();
			$attribute->set_id( wc_attribute_taxonomy_id_by_name( $taxonomy ) );
			$attribute->set_name( $taxonomy );
			$attribute->set_options( array_map( static fn( $v ) => get_term_by( 'slug', strtolower( $v ), $taxonomy )->term_id, $values ) );
			$attribute->set_visible( true );
			$attribute->set_variation( true );
			$attributes[] = $attribute;
		}

		$product = new WC_Product_Variable();
		$product->set_name( $name );
		$product->set_sku( $stem );
		$product->set_short_description( $copy );
		$product->set_description( $copy . "\n\nSample product: replace the description, materials, care instructions, price and photography before launch." );
		$product->set_category_ids( array_filter( array( $term->term_id, $term->parent ) ) );
		$product->set_attributes( $attributes );
		$product->set_weight( (string) $weight );
		$product->set_image_id( (int) reset( $images ) );
		$product->set_gallery_image_ids( array_slice( array_filter( array_values( $images ) ), 1 ) );
		$product->set_reviews_allowed( true );
		$product->set_date_created( time() - ( $index * 8 % 21 ) * DAY_IN_SECONDS );
		$product->update_meta_data( '_i6_sample', 1 );
		$product->save();

		$n = 0;
		foreach ( $colours as $colour ) {
			foreach ( $sizes ? $sizes : array( '' ) as $size ) {
				$variation = new WC_Product_Variation();
				$variation->set_parent_id( $product->get_id() );
				$variation->set_attributes(
					array_filter(
						array(
							'pa_colour' => strtolower( $colour ),
							'pa_size'   => strtolower( $size ),
						)
					)
				);
				$variation->set_sku( implode( '-', array_filter( array( $stem, self::COLOURS[ $colour ][0], $size ) ) ) );
				$variation->set_regular_price( $price );
				$variation->set_sale_price( $sale );
				$variation->set_image_id( $images[ $colour ] );
				$variation->set_manage_stock( true );
				// Spread that includes a few low and sold-out sizes, so those states can be seen.
				$variation->set_stock_quantity( ( $index * 7 + $n * 5 ) % 29 );
				$variation->set_backorders( 'no' );
				$variation->save();
				++$n;
			}
		}
		WC_Product_Variable::sync( $product->get_id() );
		return $product->get_id();
	}

	/**
	 * Delete sample products that have never been ordered, and hide the rest.
	 *
	 * @param int $batch Products per call.
	 * @return int Products left to process.
	 */
	public static function remove_samples( int $batch ): int {
		global $wpdb;
		$ids = get_posts(
			array(
				'post_type'   => 'product',
				'post_status' => array( 'publish', 'private', 'draft' ),
				'meta_key'    => '_i6_sample', // phpcs:ignore WordPress.DB.SlowDBQuery
				'fields'      => 'ids',
				'numberposts' => -1,
			)
		);
		foreach ( array_slice( $ids, 0, $batch ) as $id ) {
			$product = wc_get_product( $id );
			$ordered = $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->prefix}wc_order_product_lookup WHERE product_id = %d LIMIT 1", $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( $ordered ) {
				$product->delete_meta_data( '_i6_sample' );
				$product->set_status( 'draft' );
				$product->save();
			} else {
				$product->delete( true );
			}
		}
		return max( 0, count( $ids ) - $batch );
	}
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Iron 6 store setup.
	 */
	class I6_Setup_CLI { // phpcs:ignore Generic.Files.OneObjectStructurePerFile, Generic.Classes.OpeningBraceSameLine

		/**
		 * Configure the store.
		 *
		 * ## OPTIONS
		 *
		 * [--taxes=<list>]
		 * : Registrations to collect for: gst,bc,sk,mb,qc
		 * ---
		 * default: gst
		 * ---
		 *
		 * @param array $args  Unused.
		 * @param array $assoc Options.
		 */
		public function setup( $args, $assoc ): void {
			foreach ( I6_Setup::store_steps() as $step => $label ) {
				'taxes' === $step ? I6_Setup::taxes( explode( ',', $assoc['taxes'] ) ) : I6_Setup::$step();
				WP_CLI::log( $label );
			}
			flush_rewrite_rules();
			WP_CLI::success( 'Store configured.' );
		}

		/** Load the sample catalogue. */
		public function samples(): void {
			foreach ( I6_Setup::catalogue() as $i => $spec ) {
				I6_Setup::product( $spec, $i );
				WP_CLI::log( $spec[1] );
			}
			WP_CLI::success( 'Sample catalogue loaded.' );
		}

		/**
		 * Remove the sample catalogue.
		 *
		 * @subcommand remove-samples
		 */
		public function remove_samples(): void {
			while ( I6_Setup::remove_samples( 5 ) ) {
				continue;
			}
			WP_CLI::success( 'Sample catalogue removed.' );
		}
	}
}
