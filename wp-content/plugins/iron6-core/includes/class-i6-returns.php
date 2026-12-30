<?php
/**
 * Return and exchange requests. Money and restocking stay with the WooCommerce refund screen.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns.
 */
class I6_Returns {

	/** Hooks. */
	public static function init(): void {
		add_action( 'woocommerce_order_details_after_order_table', array( __CLASS__, 'render' ), 20 );
		// Handled on the storefront, where the customer's session and notices are available.
		add_action( 'template_redirect', array( __CLASS__, 'handle' ), 5 );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'eraser' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporter' ) );
	}

	/** Statuses and labels. */
	public static function statuses(): array {
		return array(
			'requested' => __( 'Requested', 'iron6-core' ),
			'approved'  => __( 'Approved', 'iron6-core' ),
			'received'  => __( 'Received', 'iron6-core' ),
			'completed' => __( 'Completed', 'iron6-core' ),
			'rejected'  => __( 'Declined', 'iron6-core' ),
		);
	}

	/** Allowed next steps for each status. */
	public static function transitions(): array {
		return array(
			'requested' => array( 'approved', 'rejected' ),
			'approved'  => array( 'received', 'rejected' ),
			'received'  => array( 'completed', 'rejected' ),
			'completed' => array(),
			'rejected'  => array(),
		);
	}

	/** Customer reasons. */
	public static function reasons(): array {
		return array(
			'too_small' => __( 'Too small', 'iron6-core' ),
			'too_large' => __( 'Too large', 'iron6-core' ),
			'faulty'    => __( 'Faulty or damaged', 'iron6-core' ),
			'wrong'     => __( 'Wrong item sent', 'iron6-core' ),
			'changed'   => __( 'Changed my mind', 'iron6-core' ),
			'other'     => __( 'Other', 'iron6-core' ),
		);
	}

	/**
	 * Requests for an order.
	 *
	 * @param int $order_id Order.
	 */
	public static function for_order( int $order_id ): array {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE order_id = %d ORDER BY id', i6_table( 'returns' ), $order_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * One request.
	 *
	 * @param int $id Return ID.
	 */
	public static function get( int $id ): ?object {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', i6_table( 'returns' ), $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * List requests.
	 *
	 * @param string $status Status or empty.
	 * @param int    $limit  Limit.
	 * @param int    $offset Offset.
	 * @return array{rows:array,total:int}
	 */
	public static function query( string $status = '', int $limit = 25, int $offset = 0 ): array {
		global $wpdb;
		// An empty status matches everything.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$total = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE ( %s = %s OR status = %s )', i6_table( 'returns' ), $status, '', $status ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE ( %s = %s OR status = %s ) ORDER BY id DESC LIMIT %d OFFSET %d', i6_table( 'returns' ), $status, '', $status, $limit, $offset ) );
		// phpcs:enable
		return compact( 'rows', 'total' );
	}

	/**
	 * Units of each line that can still be returned.
	 *
	 * @param WC_Order $order Order.
	 * @return array<int,array{name:string,qty:int}>
	 */
	public static function returnable( WC_Order $order ): array {
		if ( ! $order->has_status( 'completed' ) || ! $order->get_date_completed() ) {
			return array();
		}
		$window = (int) i6_setting( 'return_window' );
		if ( $order->get_date_completed()->getTimestamp() + $window * DAY_IN_SECONDS < time() ) {
			return array();
		}
		$claimed = array();
		foreach ( self::for_order( $order->get_id() ) as $request ) {
			// Completed requests are covered by the refund on the order, except exchanges, which have none.
			if ( 'rejected' === $request->status || ( 'completed' === $request->status && 'refund' === $request->resolution ) ) {
				continue;
			}
			foreach ( (array) json_decode( $request->items, true ) as $item_id => $qty ) {
				$claimed[ $item_id ] = ( $claimed[ $item_id ] ?? 0 ) + (int) $qty;
			}
		}
		$out = array();
		foreach ( $order->get_items() as $item_id => $item ) {
			$qty = $item->get_quantity() - absint( $order->get_qty_refunded_for_item( $item_id ) ) - ( $claimed[ $item_id ] ?? 0 );
			if ( $qty > 0 ) {
				$out[ $item_id ] = array(
					'name' => $item->get_name(),
					'qty'  => (int) $qty,
				);
			}
		}
		return $out;
	}

	/**
	 * Create a request.
	 *
	 * @param WC_Order $order Order.
	 * @param array    $data  items (item ID => quantity), reason, resolution, note.
	 * @return int|WP_Error
	 */
	public static function create( WC_Order $order, array $data ) {
		global $wpdb;
		$allowed = self::returnable( $order );
		$items   = array();
		foreach ( (array) ( $data['items'] ?? array() ) as $item_id => $qty ) {
			$qty = absint( $qty );
			if ( ! $qty ) {
				continue;
			}
			if ( ! isset( $allowed[ $item_id ] ) || $qty > $allowed[ $item_id ]['qty'] ) {
				return new WP_Error( 'i6_items', __( 'One of those items can no longer be returned. Please check the quantities.', 'iron6-core' ) );
			}
			$items[ (int) $item_id ] = $qty;
		}
		if ( ! $items ) {
			return new WP_Error( 'i6_items', __( 'Choose at least one item to return.', 'iron6-core' ) );
		}
		if ( ! isset( self::reasons()[ $data['reason'] ?? '' ] ) ) {
			return new WP_Error( 'i6_reason', __( 'Choose a reason for the return.', 'iron6-core' ) );
		}
		$now = current_time( 'mysql', true );
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			i6_table( 'returns' ),
			array(
				'order_id'      => $order->get_id(),
				'customer_id'   => $order->get_customer_id(),
				'resolution'    => 'exchange' === ( $data['resolution'] ?? '' ) ? 'exchange' : 'refund',
				'reason'        => $data['reason'],
				'customer_note' => mb_substr( (string) ( $data['note'] ?? '' ), 0, 2000 ),
				'admin_note'    => '',
				'items'         => wp_json_encode( $items ),
				'created_at'    => $now,
				'updated_at'    => $now,
			)
		);
		$id = (int) $wpdb->insert_id;
		if ( ! $id ) {
			return new WP_Error( 'i6_db', __( 'We could not save your request. Please contact us.', 'iron6-core' ) );
		}
		/* translators: %d: return number. */
		$order->add_order_note( sprintf( __( 'Return request #%d submitted by the customer.', 'iron6-core' ), $id ) );
		I6_Audit::log( 'return', 'return', $id, "Return #{$id} requested on order #{$order->get_id()}" );

		/* translators: %d: return number. */
		i6_send_mail( (string) get_option( 'woocommerce_email_from_address', get_option( 'admin_email' ) ), sprintf( __( 'New return request #%d', 'iron6-core' ), $id ), '<p><a href="' . esc_url( admin_url( 'admin.php?page=iron6-returns&return=' . $id ) ) . '">' . esc_html__( 'Review the request', 'iron6-core' ) . '</a></p>' );
		self::notify( $id );
		return $id;
	}

	/**
	 * Move a request to its next status.
	 *
	 * @param int    $id     Return.
	 * @param string $status New status.
	 * @param string $note   Message for the customer, stored with the request.
	 * @return true|WP_Error
	 */
	public static function set_status( int $id, string $status, string $note = '' ) {
		global $wpdb;
		$request = self::get( $id );
		if ( ! $request || ! in_array( $status, self::transitions()[ $request->status ] ?? array(), true ) ) {
			return new WP_Error( 'i6_status', __( 'That return cannot move to that status.', 'iron6-core' ) );
		}
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			i6_table( 'returns' ),
			array(
				'status'     => $status,
				'admin_note' => $note ? $note : $request->admin_note,
				'updated_at' => current_time( 'mysql', true ),
			),
			array( 'id' => $id )
		);
		I6_Audit::log( 'return', 'return', $id, "Return #{$id}: {$request->status} to {$status}" );
		$order = wc_get_order( $request->order_id );
		if ( $order ) {
			/* translators: 1: return number, 2: status. */
			$order->add_order_note( sprintf( __( 'Return #%1$d is now: %2$s.', 'iron6-core' ), $id, self::statuses()[ $status ] ) );
		}
		self::notify( $id );
		return true;
	}

	/**
	 * Email the customer about the current status.
	 *
	 * @param int $id Return.
	 */
	private static function notify( int $id ): void {
		$request = self::get( $id );
		$order   = $request ? wc_get_order( $request->order_id ) : false;
		if ( ! $order || ! $order->get_billing_email() ) {
			return;
		}
		$messages = array(
			'requested' => __( 'We have your return request and will review it shortly. Please do not send anything back yet.', 'iron6-core' ),
			'approved'  => __( 'Your return is approved. Please pack the items unworn with their tags on and follow the instructions below.', 'iron6-core' ),
			'received'  => __( 'Your return has arrived and is being checked.', 'iron6-core' ),
			'completed' => __( 'Your return is complete. For refunds, the payment provider may take several business days to show the credit.', 'iron6-core' ),
			'rejected'  => __( 'We are unable to accept this return.', 'iron6-core' ),
		);
		$html     = '<p>' . esc_html( $messages[ $request->status ] ) . '</p>';
		if ( $request->admin_note && 'requested' !== $request->status ) {
			$html .= '<p>' . nl2br( esc_html( $request->admin_note ) ) . '</p>';
		}
		$html .= '<ul>';
		foreach ( (array) json_decode( $request->items, true ) as $item_id => $qty ) {
			$item  = $order->get_item( $item_id );
			$html .= '<li>' . esc_html( ( $item ? $item->get_name() : '#' . $item_id ) . ' x ' . $qty ) . '</li>';
		}
		$html .= '</ul>';
		/* translators: 1: return number, 2: order number. */
		i6_send_mail( $order->get_billing_email(), sprintf( __( 'Return #%1$d for order %2$s', 'iron6-core' ), $id, $order->get_order_number() ), $html );
	}

	/**
	 * Return section below the order, for account holders and for guests using order tracking.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function render( $order ): void {
		if ( is_order_received_page() || ! $order instanceof WC_Order ) {
			return;
		}
		$requests = self::for_order( $order->get_id() );
		$items    = self::returnable( $order );
		if ( ! $requests && ! $items ) {
			return;
		}
		echo '<section class="i6-returns" id="i6-returns"><h2>' . esc_html__( 'Returns and exchanges', 'iron6-core' ) . '</h2>';
		if ( $requests ) {
			echo '<ul class="i6-returns__list">';
			foreach ( $requests as $request ) {
				echo '<li>' . esc_html(
					sprintf(
						/* translators: 1: return number, 2: date, 3: status. */
						__( 'Return #%1$d, requested %2$s: %3$s', 'iron6-core' ),
						$request->id,
						get_date_from_gmt( $request->created_at, get_option( 'date_format' ) ),
						self::statuses()[ $request->status ] ?? $request->status
					)
				) . '</li>';
			}
			echo '</ul>';
		}
		if ( $items ) {
			?>
			<details class="i6-returns__form">
				<summary class="button"><?php esc_html_e( 'Request a return', 'iron6-core' ); ?></summary>
				<form method="post" action="<?php echo esc_url( home_url( '/' ) ); ?>">
					<input type="hidden" name="i6_return" value="1">
					<input type="hidden" name="order_id" value="<?php echo esc_attr( $order->get_id() ); ?>">
					<input type="hidden" name="order_key" value="<?php echo esc_attr( $order->get_order_key() ); ?>">
					<?php wp_nonce_field( 'i6_return_' . $order->get_id(), 'i6_nonce' ); ?>
					<fieldset>
						<legend><?php esc_html_e( 'How many of each item are you returning?', 'iron6-core' ); ?></legend>
						<?php foreach ( $items as $item_id => $item ) : ?>
							<p class="i6-returns__item">
								<label for="i6-r-<?php echo esc_attr( $item_id ); ?>"><?php echo esc_html( $item['name'] ); ?></label>
								<input type="number" inputmode="numeric" min="0" max="<?php echo esc_attr( $item['qty'] ); ?>" value="0" id="i6-r-<?php echo esc_attr( $item_id ); ?>" name="items[<?php echo esc_attr( $item_id ); ?>]">
							</p>
						<?php endforeach; ?>
					</fieldset>
					<p>
						<label for="i6-r-reason"><?php esc_html_e( 'Reason', 'iron6-core' ); ?></label>
						<select id="i6-r-reason" name="reason" required>
							<option value=""><?php esc_html_e( 'Choose a reason', 'iron6-core' ); ?></option>
							<?php foreach ( self::reasons() as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<p>
						<label for="i6-r-res"><?php esc_html_e( 'I would like', 'iron6-core' ); ?></label>
						<select id="i6-r-res" name="resolution">
							<option value="refund"><?php esc_html_e( 'A refund', 'iron6-core' ); ?></option>
							<option value="exchange"><?php esc_html_e( 'An exchange', 'iron6-core' ); ?></option>
						</select>
					</p>
					<p>
						<label for="i6-r-note"><?php esc_html_e( 'Anything we should know? For exchanges, tell us the size and colour you want.', 'iron6-core' ); ?></label>
						<textarea id="i6-r-note" name="note" rows="3" maxlength="2000"></textarea>
					</p>
					<button type="submit" class="button alt"><?php esc_html_e( 'Send request', 'iron6-core' ); ?></button>
				</form>
			</details>
			<?php
		}
		echo '</section>';
	}

	/** Customer submission. */
	public static function handle(): void {
		if ( empty( $_POST['i6_return'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- Checked next.
			return;
		}
		$order_id = absint( $_POST['order_id'] ?? 0 );
		check_admin_referer( 'i6_return_' . $order_id, 'i6_nonce' );
		$order = wc_get_order( $order_id );
		$key   = sanitize_text_field( wp_unslash( $_POST['order_key'] ?? '' ) );
		// The key proves access: it is only shown to the order's owner or after an email match.
		if ( ! $order instanceof WC_Order || ! hash_equals( $order->get_order_key(), $key ) ) {
			wp_die( esc_html__( 'We could not find that order.', 'iron6-core' ), '', array( 'response' => 403 ) );
		}
		WC()->session->set_customer_session_cookie( true );
		$result = self::create(
			$order,
			array(
				'items'      => array_map( 'absint', (array) wp_unslash( $_POST['items'] ?? array() ) ),
				'reason'     => sanitize_key( wp_unslash( $_POST['reason'] ?? '' ) ),
				'resolution' => sanitize_key( wp_unslash( $_POST['resolution'] ?? '' ) ),
				'note'       => sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) ),
			)
		);
		if ( is_wp_error( $result ) ) {
			wc_add_notice( $result->get_error_message(), 'error' );
		} else {
			wc_add_notice( __( 'Your return request has been sent. We will email you once it is reviewed.', 'iron6-core' ) );
		}
		$owner = is_user_logged_in() && get_current_user_id() === $order->get_customer_id();
		$track = get_page_by_path( 'order-tracking' );
		wp_safe_redirect( $owner ? $order->get_view_order_url() : ( $track ? get_permalink( $track ) : home_url( '/' ) ) );
		exit;
	}

	/**
	 * Privacy export.
	 *
	 * @param array $exporters Exporters.
	 */
	public static function exporter( $exporters ): array {
		$exporters['i6-returns'] = array(
			'exporter_friendly_name' => __( 'Return requests', 'iron6-core' ),
			'callback'               => static function ( $email ) {
				$data = array();
				foreach ( self::by_email( $email ) as $r ) {
					$data[] = array(
						'group_id'    => 'i6-returns',
						'group_label' => __( 'Return requests', 'iron6-core' ),
						'item_id'     => 'return-' . $r->id,
						'data'        => array(
							array(
								'name'  => __( 'Order', 'iron6-core' ),
								'value' => $r->order_id,
							),
							array(
								'name'  => __( 'Status', 'iron6-core' ),
								'value' => $r->status,
							),
							array(
								'name'  => __( 'Note', 'iron6-core' ),
								'value' => $r->customer_note,
							),
						),
					);
				}
				return array(
					'data' => $data,
					'done' => true,
				);
			},
		);
		return $exporters;
	}

	/**
	 * Privacy erasure: keep the record, drop the free text.
	 *
	 * @param array $erasers Erasers.
	 */
	public static function eraser( $erasers ): array {
		$erasers['i6-returns'] = array(
			'eraser_friendly_name' => __( 'Return requests', 'iron6-core' ),
			'callback'             => static function ( $email ) {
				global $wpdb;
				$rows = self::by_email( $email );
				foreach ( $rows as $r ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery
					$wpdb->update(
						i6_table( 'returns' ),
						array(
							'customer_note' => '',
							'customer_id'   => 0,
						),
						array( 'id' => $r->id )
					);
				}
				return array(
					'items_removed'  => count( $rows ),
					'items_retained' => false,
					'messages'       => array(),
					'done'           => true,
				);
			},
		);
		return $erasers;
	}

	/**
	 * Requests on any order placed with an email address.
	 *
	 * @param string $email Email.
	 */
	private static function by_email( string $email ): array {
		$out = array();
		foreach ( wc_get_orders(
			array(
				'billing_email' => $email,
				'limit'         => -1,
				'return'        => 'ids',
			)
		) as $order_id ) {
			$out = array_merge( $out, self::for_order( (int) $order_id ) );
		}
		return $out;
	}
}
