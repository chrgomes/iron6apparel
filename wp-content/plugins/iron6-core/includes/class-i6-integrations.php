<?php
/**
 * Google Analytics 4 e-commerce events, loaded only after the visitor accepts analytics.
 *
 * Every event is also dispatched in the browser as an `i6:event` CustomEvent once consent is given,
 * which is the hook for a later Meta Pixel. Do not run this beside another GA4 plugin.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Integrations.
 */
class I6_Integrations {

	/**
	 * Events for the current page.
	 *
	 * @var array
	 */
	private static $events = array();

	/** Hooks. */
	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_footer', array( __CLASS__, 'data' ), 5 );
		add_action( 'woocommerce_after_single_product', array( __CLASS__, 'view_item' ) );
		add_action( 'woocommerce_before_checkout_form', array( __CLASS__, 'begin_checkout' ) );
		add_action( 'woocommerce_thankyou', array( __CLASS__, 'purchase' ) );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'store_client' ) );
		add_action( 'woocommerce_refund_created', array( __CLASS__, 'refund' ), 20, 2 );
		add_filter( 'woocommerce_loop_add_to_cart_args', array( __CLASS__, 'loop_args' ), 10, 2 );
	}

	/** Is GA4 set up? */
	public static function enabled(): bool {
		return (bool) preg_match( '/^G-[A-Z0-9]+$/', (string) i6_setting( 'ga4_id' ) );
	}

	/** Script and consent banner styles. */
	public static function enqueue(): void {
		if ( self::enabled() ) {
			wp_enqueue_script( 'i6-analytics', I6_URL . 'assets/js/analytics.js', array(), I6_VERSION, true );
			wp_enqueue_style( 'i6-consent', I6_URL . 'assets/css/consent.css', array(), I6_VERSION );
		}
	}

	/** Page data for the script. */
	public static function data(): void {
		if ( self::enabled() ) {
			wp_add_inline_script(
				'i6-analytics',
				'window.i6Analytics=' . wp_json_encode(
					array(
						'id'       => i6_setting( 'ga4_id' ),
						'currency' => get_woocommerce_currency(),
						'events'   => self::$events,
						'privacy'  => get_privacy_policy_url(),
					),
					JSON_HEX_TAG | JSON_HEX_AMP
				) . ';',
				'before'
			);
		}
	}

	/**
	 * GA4 item.
	 *
	 * @param WC_Product $product Product or variation.
	 * @param int        $qty     Quantity.
	 * @param float|null $price   Unit price paid.
	 */
	private static function item( WC_Product $product, int $qty = 1, ?float $price = null ): array {
		$parent = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
		$terms  = get_the_terms( $parent, 'product_cat' );
		$terms  = is_array( $terms ) ? $terms : array();
		$top    = current( wp_list_filter( $terms, array( 'parent' => 0 ) ) );
		$sub    = current( wp_list_filter( $terms, array( 'parent' => 0 ), 'NOT' ) );
		return array(
			'item_id'        => $product->get_sku() ? $product->get_sku() : (string) $product->get_id(),
			'item_name'      => $product->get_title(),
			'item_brand'     => 'Iron 6 Apparel',
			'item_category'  => $top ? $top->name : '',
			'item_category2' => $sub ? $sub->name : '',
			'item_variant'   => $product->is_type( 'variation' ) ? wc_get_formatted_variation( $product, true, false ) : '',
			'price'          => $price ?? (float) wc_get_price_to_display( $product ),
			'quantity'       => $qty,
		);
	}

	/** Product view. */
	public static function view_item(): void {
		global $product;
		if ( $product instanceof WC_Product ) {
			$item           = self::item( $product );
			self::$events[] = array(
				'name'   => 'view_item',
				'params' => array(
					'value' => $item['price'],
					'items' => array( $item ),
				),
			);
		}
	}

	/** Checkout started. */
	public static function begin_checkout(): void {
		if ( ! WC()->cart || WC()->cart->is_empty() ) {
			return;
		}
		$items = array();
		foreach ( WC()->cart->get_cart() as $line ) {
			$items[] = self::item( $line['data'], (int) $line['quantity'] );
		}
		self::$events[] = array(
			'name'   => 'begin_checkout',
			'params' => array(
				'value' => (float) WC()->cart->get_cart_contents_total(),
				'items' => $items,
			),
		);
	}

	/**
	 * Order placed.
	 *
	 * @param int $order_id Order.
	 */
	public static function purchase( $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order || $order->has_status( 'failed' ) ) {
			return;
		}
		$items = array();
		foreach ( $order->get_items() as $line ) {
			$product = $line->get_product();
			if ( $product ) {
				$items[] = self::item( $product, (int) $line->get_quantity(), (float) $order->get_item_total( $line, false ) );
			}
		}
		self::$events[] = array(
			'name'   => 'purchase',
			'params' => array(
				'transaction_id' => $order->get_order_number(),
				'value'          => (float) $order->get_total(),
				'tax'            => (float) $order->get_total_tax(),
				'shipping'       => (float) $order->get_shipping_total(),
				'coupon'         => implode( ',', $order->get_coupon_codes() ),
				'items'          => $items,
			),
		);
	}

	/**
	 * Keep the GA client ID so a refund can be reported, only when the visitor accepted analytics.
	 *
	 * @param WC_Order $order Order being created.
	 */
	public static function store_client( $order ): void {
		$consent = sanitize_key( wp_unslash( $_COOKIE['i6_consent'] ?? '' ) );
		$ga      = sanitize_text_field( wp_unslash( $_COOKIE['_ga'] ?? '' ) );
		if ( 'granted' === $consent && preg_match( '/^GA\d\.\d\.(\d+\.\d+)$/', $ga, $m ) ) {
			$order->update_meta_data( '_i6_ga_client', $m[1] );
		}
	}

	/**
	 * Report a refund from the server.
	 *
	 * @param int   $refund_id Refund.
	 * @param array $args      Arguments.
	 */
	public static function refund( $refund_id, $args ): void {
		$order  = wc_get_order( $args['order_id'] ?? 0 );
		$secret = i6_setting( 'ga4_secret' );
		if ( ! $order || ! $secret || ! self::enabled() || ! $order->get_meta( '_i6_ga_client' ) ) {
			return;
		}
		wp_remote_post(
			add_query_arg(
				array(
					'measurement_id' => i6_setting( 'ga4_id' ),
					'api_secret'     => rawurlencode( $secret ),
				),
				'https://www.google-analytics.com/mp/collect'
			),
			array(
				'blocking' => false,
				'headers'  => array( 'Content-Type' => 'application/json' ),
				'body'     => wp_json_encode(
					array(
						'client_id' => $order->get_meta( '_i6_ga_client' ),
						'events'    => array(
							array(
								'name'   => 'refund',
								'params' => array(
									'transaction_id' => $order->get_order_number(),
									'currency'       => $order->get_currency(),
									'value'          => (float) ( $args['amount'] ?? 0 ),
								),
							),
						),
					)
				),
			)
		);
	}

	/**
	 * Name and price for add-to-cart events from product grids.
	 *
	 * @param array      $args    Link arguments.
	 * @param WC_Product $product Product.
	 */
	public static function loop_args( $args, $product ): array {
		$args['attributes']['data-i6_name']  = $product->get_name();
		$args['attributes']['data-i6_price'] = (string) wc_get_price_to_display( $product );
		return $args;
	}
}
