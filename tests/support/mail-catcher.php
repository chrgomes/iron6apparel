<?php
/**
 * Test support: copy to wp-content/mu-plugins on a TEST site. Writes email to a file instead of sending it.
 *
 * @package Iron6
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'pre_wp_mail',
	static function ( $ignored, $mail ) {
		$mail['to'] = implode( ',', (array) $mail['to'] );
		// phpcs:ignore WordPress.WP.AlternativeFunctions
		file_put_contents( WP_CONTENT_DIR . '/test-mail.jsonl', wp_json_encode( array_intersect_key( $mail, array_flip( array( 'to', 'subject', 'message', 'headers' ) ) ) ) . "\n", FILE_APPEND | LOCK_EX );
		return true;
	},
	10,
	2
);
