<?php
/**
 * Newsletter subscribers with recorded, confirmed consent and one-click unsubscribe.
 *
 * Fires `i6_subscribed` and `i6_unsubscribed` with the email address, for an email platform to hook.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Newsletter.
 */
class I6_Newsletter {

	/** Hooks. */
	public static function init(): void {
		// Public forms sit on cached pages, so they use a honeypot, a throttle and email confirmation instead of a nonce.
		add_action( 'admin_post_i6_subscribe', array( __CLASS__, 'handle_subscribe' ) );
		add_action( 'admin_post_nopriv_i6_subscribe', array( __CLASS__, 'handle_subscribe' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_link' ) );
		add_action( 'woocommerce_edit_account_form', array( __CLASS__, 'account_field' ) );
		add_action( 'woocommerce_save_account_details', array( __CLASS__, 'save_account' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'eraser' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporter' ) );
	}

	/** Consent wording, stored with every opt-in. */
	public static function consent_text(): string {
		return __( 'Yes, email me about new products and offers from Iron 6 Apparel. I can unsubscribe at any time.', 'iron6-core' );
	}

	/**
	 * Find a subscriber.
	 *
	 * @param string $email Email.
	 */
	public static function find( string $email ): ?object {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE email = %s', i6_table( 'subscribers' ), strtolower( $email ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Opt an address in.
	 *
	 * @param string $email     Email.
	 * @param string $source    Where consent was given.
	 * @param bool   $confirmed True when the address is already proven, such as a signed-in customer.
	 */
	public static function subscribe( string $email, string $source, bool $confirmed = false ): bool {
		global $wpdb;
		$email = strtolower( sanitize_email( $email ) );
		if ( ! is_email( $email ) ) {
			return false;
		}
		$existing = self::find( $email );
		if ( $existing && 'subscribed' === $existing->status ) {
			return true;
		}
		$now   = current_time( 'mysql', true );
		$token = wp_generate_password( 40, false );
		$row   = array(
			'email'           => $email,
			'status'          => $confirmed ? 'subscribed' : 'pending',
			'source'          => $source,
			'consent_text'    => self::consent_text(),
			'token'           => $token,
			'consented_at'    => $confirmed ? $now : null,
			'unsubscribed_at' => null,
			'created_at'      => $now,
		);
		$wpdb->replace( i6_table( 'subscribers' ), $row ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $confirmed ) {
			do_action( 'i6_subscribed', $email );
		} else {
			$link = add_query_arg( 'i6_confirm', $token, home_url( '/' ) );
			i6_send_mail( $email, __( 'Confirm your subscription', 'iron6-core' ), '<p>' . esc_html__( 'Confirm that you want emails about new products and offers from Iron 6 Apparel. If you did not ask for this, ignore this message.', 'iron6-core' ) . '</p><p><a href="' . esc_url( $link ) . '">' . esc_html__( 'Confirm subscription', 'iron6-core' ) . '</a></p>' );
		}
		return true;
	}

	/**
	 * Opt an address out.
	 *
	 * @param string $email Email.
	 */
	public static function unsubscribe( string $email ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$done = $wpdb->update(
			i6_table( 'subscribers' ),
			array(
				'status'          => 'unsubscribed',
				'unsubscribed_at' => current_time( 'mysql', true ),
			),
			array( 'email' => strtolower( $email ) )
		);
		if ( $done ) {
			do_action( 'i6_unsubscribed', $email );
		}
	}

	/** Public form submission. */
	public static function handle_subscribe(): void {
		// phpcs:disable WordPress.Security.NonceVerification -- See init().
		$back = wp_get_referer() ? wp_get_referer() : home_url( '/' );
		$bot  = ! empty( $_POST['website'] );
		$ok   = ! empty( $_POST['consent'] ) && is_email( sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ) );
		if ( $ok && ! $bot && ! i6_throttled( 'subscribe' ) ) {
			self::subscribe( sanitize_email( wp_unslash( $_POST['email'] ) ), 'coming-soon' === sanitize_key( wp_unslash( $_POST['source'] ?? '' ) ) ? 'coming-soon' : 'footer' );
		}
		// phpcs:enable
		wp_safe_redirect( add_query_arg( 'i6_news', $ok ? 'check' : 'invalid', remove_query_arg( 'i6_news', $back ) ) . '#newsletter' );
		exit;
	}

	/** Confirm and unsubscribe links. */
	public static function handle_link(): void {
		global $wpdb;
		foreach ( array( 'i6_confirm', 'i6_unsubscribe' ) as $param ) {
			// phpcs:ignore WordPress.Security.NonceVerification -- The token is the credential.
			$token = isset( $_GET[ $param ] ) ? sanitize_text_field( wp_unslash( $_GET[ $param ] ) ) : '';
			if ( strlen( $token ) !== 40 ) {
				continue;
			}
			$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE token = %s', i6_table( 'subscribers' ), $token ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( $row && 'i6_confirm' === $param && 'pending' === $row->status ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->update(
					i6_table( 'subscribers' ),
					array(
						'status'       => 'subscribed',
						'consented_at' => current_time( 'mysql', true ),
					),
					array( 'id' => $row->id )
				);
				do_action( 'i6_subscribed', $row->email );
			} elseif ( $row && 'i6_unsubscribe' === $param ) {
				self::unsubscribe( $row->email );
			}
			$state = 'i6_confirm' === $param ? 'confirmed' : 'unsubscribed';
			wp_safe_redirect( add_query_arg( 'i6_news', $row ? $state : 'invalid', home_url( '/' ) ) . '#newsletter' );
			exit;
		}
	}

	/** Preference on the account details page. */
	public static function account_field(): void {
		$row = self::find( wp_get_current_user()->user_email );
		?>
		<fieldset>
			<legend><?php esc_html_e( 'Communication preferences', 'iron6-core' ); ?></legend>
			<p class="form-row">
				<label class="woocommerce-form__label-for-checkbox"><input type="checkbox" name="i6_newsletter" value="1" <?php checked( $row && 'subscribed' === $row->status ); ?>> <span><?php echo esc_html( self::consent_text() ); ?></span></label>
			</p>
		</fieldset>
		<?php
	}

	/**
	 * Save the preference. WooCommerce has verified the form's nonce.
	 *
	 * @param int $user_id User.
	 */
	public static function save_account( $user_id ): void {
		$email = get_userdata( $user_id )->user_email;
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( ! empty( $_POST['i6_newsletter'] ) ) {
			self::subscribe( $email, 'account', true );
		} else {
			self::unsubscribe( $email );
		}
	}

	/**
	 * Privacy export.
	 *
	 * @param array $exporters Exporters.
	 */
	public static function exporter( $exporters ): array {
		$exporters['i6-newsletter'] = array(
			'exporter_friendly_name' => __( 'Newsletter', 'iron6-core' ),
			'callback'               => static function ( $email ) {
				$row  = self::find( $email );
				$data = array();
				if ( $row ) {
					$pairs = array();
					foreach ( array( 'email', 'status', 'source', 'consent_text', 'consented_at', 'unsubscribed_at' ) as $field ) {
						$pairs[] = array(
							'name'  => $field,
							'value' => (string) $row->$field,
						);
					}
					$data[] = array(
						'group_id'    => 'i6-newsletter',
						'group_label' => __( 'Newsletter', 'iron6-core' ),
						'item_id'     => 'subscriber-' . $row->id,
						'data'        => $pairs,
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
	 * Privacy erasure.
	 *
	 * @param array $erasers Erasers.
	 */
	public static function eraser( $erasers ): array {
		$erasers['i6-newsletter'] = array(
			'eraser_friendly_name' => __( 'Newsletter', 'iron6-core' ),
			'callback'             => static function ( $email ) {
				global $wpdb;
				$gone = $wpdb->delete( i6_table( 'subscribers' ), array( 'email' => strtolower( $email ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				return array(
					'items_removed'  => (int) $gone,
					'items_retained' => false,
					'messages'       => array(),
					'done'           => true,
				);
			},
		);
		return $erasers;
	}
}
