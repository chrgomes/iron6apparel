<?php
/**
 * Application-level hardening. Firewall, malware scanning, login rate limiting and two-factor
 * sign-in are left to the hosting plan and a dedicated plugin (see docs/SECURITY.md).
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Security.
 */
class I6_Security {

	/** Hooks. */
	public static function init(): void {
		add_filter( 'xmlrpc_enabled', '__return_false' );
		add_filter( 'the_generator', '__return_empty_string' );
		remove_action( 'wp_head', 'wp_generator' );
		add_filter( 'wp_headers', array( __CLASS__, 'headers' ) );
		add_filter( 'login_errors', array( __CLASS__, 'login_error' ) );
		add_filter( 'rest_endpoints', array( __CLASS__, 'hide_users' ) );
		add_action( 'template_redirect', array( __CLASS__, 'block_author_scan' ), 1 );
		add_filter( 'wp_sitemaps_add_provider', array( __CLASS__, 'no_user_sitemap' ), 10, 2 );
		add_action( 'admin_notices', array( __CLASS__, 'two_factor_notice' ) );
	}

	/**
	 * Response headers.
	 *
	 * @param array $headers Headers.
	 */
	public static function headers( $headers ): array {
		$headers['X-Content-Type-Options'] = 'nosniff';
		$headers['X-Frame-Options']        = 'SAMEORIGIN';
		$headers['Referrer-Policy']        = 'strict-origin-when-cross-origin';
		// Payment Request stays available to Stripe and PayPal wallets.
		$headers['Permissions-Policy'] = 'camera=(), microphone=(), geolocation=()';
		unset( $headers['X-Pingback'] );
		return $headers;
	}

	/** Do not reveal whether the user name or the password was wrong. */
	public static function login_error(): string {
		return esc_html__( 'Those sign-in details are not correct.', 'iron6-core' );
	}

	/**
	 * Hide the user list from visitors.
	 *
	 * @param array $endpoints REST endpoints.
	 */
	public static function hide_users( $endpoints ): array {
		if ( ! current_user_can( 'edit_posts' ) ) {
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $endpoints;
	}

	/** Author archives are unused by the store and leak user names. */
	public static function block_author_scan(): void {
		if ( is_author() ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}

	/**
	 * Drop the author sitemap.
	 *
	 * @param object $provider Provider.
	 * @param string $name     Name.
	 * @return object|false
	 */
	public static function no_user_sitemap( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	}

	/** Prompt administrators until a two-factor plugin is active. */
	public static function two_factor_notice(): void {
		$screen = get_current_screen();
		if ( ! $screen || ! str_contains( $screen->id, 'iron6' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		if ( class_exists( 'Two_Factor_Core' ) || defined( 'WORDFENCE_VERSION' ) || defined( 'WORDFENCE_LS_VERSION' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Two-factor sign-in is not active. Install the "Two Factor" or "Wordfence" plugin before launch.', 'iron6-core' ) . '</p></div>';
	}
}
