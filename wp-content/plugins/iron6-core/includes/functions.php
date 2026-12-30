<?php
/**
 * Shared helpers.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default settings.
 *
 * @return array<string,mixed>
 */
function i6_default_settings(): array {
	return array(
		'return_window'    => 30,
		'audit_days'       => 365,
		'ga4_id'           => '',
		'ga4_secret'       => '',
		'instagram'        => '',
		'facebook'         => '',
		'tiktok'           => '',
		'youtube'          => '',
		'size_guide_page'  => 0,
		'delete_on_remove' => 0,
	);
}

/**
 * Read one Iron 6 setting.
 *
 * @param string $key Setting key.
 * @return mixed
 */
function i6_setting( string $key ) {
	$settings = wp_parse_args( (array) get_option( 'i6_settings', array() ), i6_default_settings() );
	return $settings[ $key ] ?? null;
}

/**
 * Prefixed name of an Iron 6 table.
 *
 * @param string $name Table name without the i6_ prefix.
 */
function i6_table( string $name ): string {
	global $wpdb;
	return $wpdb->prefix . 'i6_' . $name;
}

/**
 * Social profile links that have been configured.
 *
 * @return array<string,string> Label => URL.
 */
function i6_social_links(): array {
	$out = array();
	foreach ( array(
		'instagram' => 'Instagram',
		'facebook'  => 'Facebook',
		'tiktok'    => 'TikTok',
		'youtube'   => 'YouTube',
	) as $key => $label ) {
		if ( i6_setting( $key ) ) {
			$out[ $label ] = i6_setting( $key );
		}
	}
	return $out;
}

/**
 * Simple per-visitor throttle for public forms.
 *
 * @param string $action Bucket name.
 * @param int    $limit  Attempts allowed per window.
 * @param int    $window Window in seconds.
 * @return bool True when the visitor is over the limit.
 */
function i6_throttled( string $action, int $limit = 5, int $window = 600 ): bool {
	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key  = 'i6_t_' . md5( $action . '|' . $ip . '|' . wp_salt() );
	$hits = (int) get_transient( $key );
	if ( $hits >= $limit ) {
		return true;
	}
	set_transient( $key, $hits + 1, $window );
	return false;
}

/**
 * Send a store-branded email through the WooCommerce mailer.
 *
 * @param string $to      Recipient.
 * @param string $subject Subject and heading.
 * @param string $html    Body, already escaped.
 */
function i6_send_mail( string $to, string $subject, string $html ): bool {
	$mailer = WC()->mailer();
	return (bool) $mailer->send( $to, $subject, $mailer->wrap_message( $subject, $html ) );
}

/**
 * Stream rows as a CSV download and stop.
 *
 * Values that a spreadsheet would run as a formula are neutralised.
 *
 * @param string   $filename File name.
 * @param string[] $headers  Column headings.
 * @param iterable $rows     Row arrays.
 */
function i6_stream_csv( string $filename, array $headers, iterable $rows ): void {
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
	$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	fputcsv( $out, $headers, ',', '"', '' );
	foreach ( $rows as $row ) {
		fputcsv( $out, array_map( 'i6_csv_cell', array_values( (array) $row ) ), ',', '"', '' );
	}
	exit;
}

/**
 * Neutralise spreadsheet formula injection.
 *
 * @param mixed $value Cell value.
 */
function i6_csv_cell( $value ): string {
	$value = (string) $value;
	return ( ! is_numeric( $value ) && preg_match( '/^[=+\-@\t\r]/', $value ) ) ? "'" . $value : $value;
}
