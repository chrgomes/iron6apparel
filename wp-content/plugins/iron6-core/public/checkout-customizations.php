<?php
/**
 * Checkout: fewer fields, newsletter consent, free-shipping progress.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Trim and order the fields.
 *
 * @param array $fields Fields.
 */
function i6_checkout_fields( $fields ): array {
	unset( $fields['billing']['billing_company'], $fields['shipping']['shipping_company'] );
	if ( isset( $fields['billing']['billing_email'] ) ) {
		$fields['billing']['billing_email']['priority'] = 5;
	}
	return $fields;
}
add_filter( 'woocommerce_checkout_fields', 'i6_checkout_fields' );

/** Optional marketing consent. Never pre-ticked, as Canadian anti-spam law requires. */
function i6_checkout_newsletter(): void {
	$row = is_user_logged_in() ? I6_Newsletter::find( wp_get_current_user()->user_email ) : null;
	if ( $row && 'subscribed' === $row->status ) {
		return;
	}
	woocommerce_form_field(
		'i6_newsletter',
		array(
			'type'  => 'checkbox',
			'class' => array( 'form-row-wide', 'i6-newsletter-field' ),
			'label' => I6_Newsletter::consent_text(),
		),
		false
	);
}
add_action( 'woocommerce_after_checkout_billing_form', 'i6_checkout_newsletter' );

/**
 * Record it once the order exists. WooCommerce has verified the checkout nonce.
 *
 * @param int      $order_id Order.
 * @param array    $data     Posted data.
 * @param WC_Order $order    Order.
 */
function i6_checkout_save_newsletter( $order_id, $data, $order ): void {
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( ! empty( $_POST['i6_newsletter'] ) ) {
		$user = $order->get_customer_id() ? get_userdata( $order->get_customer_id() ) : false;
		// A guest can type any address, so guests confirm by email.
		I6_Newsletter::subscribe( $order->get_billing_email(), 'checkout', $user && strtolower( $user->user_email ) === strtolower( $order->get_billing_email() ) );
	}
}
add_action( 'woocommerce_checkout_order_processed', 'i6_checkout_save_newsletter', 10, 3 );

/** Amount left until free shipping, for the customer's zone. */
function i6_free_shipping_notice(): void {
	if ( ! WC()->cart || ! WC()->cart->needs_shipping() ) {
		return;
	}
	$packages = WC()->cart->get_shipping_packages();
	if ( ! $packages ) {
		return;
	}
	$zone = WC_Shipping_Zones::get_zone_matching_package( reset( $packages ) );
	foreach ( $zone->get_shipping_methods( true ) as $method ) {
		if ( 'free_shipping' !== $method->id || 'min_amount' !== $method->requires ) {
			continue;
		}
		// The same total WooCommerce compares with the threshold.
		$total = WC()->cart->get_displayed_subtotal() - WC()->cart->get_discount_total();
		$left  = (float) $method->min_amount - $total;
		echo '<p class="i6-free-shipping">';
		if ( $left > 0 ) {
			/* translators: %s: amount. */
			echo wp_kses_post( sprintf( __( 'Spend %s more for free shipping.', 'iron6-core' ), '<strong>' . wc_price( $left ) . '</strong>' ) );
		} else {
			esc_html_e( 'Your order ships free.', 'iron6-core' );
		}
		echo '</p>';
		return;
	}
}
add_action( 'woocommerce_before_cart_totals', 'i6_free_shipping_notice' );
