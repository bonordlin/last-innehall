<?php
/**
 * Content restriction logic, redirects, and search engine verification.
 *
 * @package Låst_Innehåll
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Class LI_Restriction
 */
class LI_Restriction {

	/**
	 * Singleton instance.
	 *
	 * @var LI_Restriction|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return LI_Restriction
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'template_redirect', array( $this, 'handle_redirect_restriction' ) );
		add_filter( 'the_content', array( $this, 'handle_content_restriction' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
	}

	/**
	 * Register CSS assets.
	 */
	public function register_assets() {
		wp_register_style(
			'li-style',
			LI_PLUGIN_URL . 'public/css/li-style.css',
			array(),
			LI_VERSION
		);

		// Proactively enqueue style in header if page is locked and replace action is active.
		if ( is_singular() ) {
			$post_id = get_the_ID();
			$lock_id = get_post_meta( $post_id, '_li_single_lock_id', true );
			if ( $lock_id ) {
				$options      = get_option( 'li_settings', array() );
				$block_action = isset( $options['block_action'] ) ? $options['block_action'] : 'replace';
				if ( 'replace' === $block_action && ! $this->user_has_access( $lock_id ) ) {
					wp_enqueue_style( 'li-style' );
				}
			}
		}
	}

	/**
	 * Handle redirect-style restriction.
	 */
	public function handle_redirect_restriction() {
		if ( ! is_singular() ) {
			return;
		}

		$post_id = get_the_ID();
		$lock_id = get_post_meta( $post_id, '_li_single_lock_id', true );

		if ( ! $lock_id ) {
			return;
		}

		// Verify term still exists.
		$term = get_term( $lock_id, 'content_lock' );
		if ( ! $term || is_wp_error( $term ) ) {
			return;
		}

		$options      = get_option( 'li_settings', array() );
		$block_action = isset( $options['block_action'] ) ? $options['block_action'] : 'replace';

		if ( 'redirect' === $block_action ) {
			if ( ! $this->user_has_access( $lock_id ) ) {
				$redirect_url = isset( $options['redirect_url'] ) ? $options['redirect_url'] : '';
				if ( empty( $redirect_url ) ) {
					$redirect_url = home_url( '/' );
				}
				wp_redirect( esc_url_raw( $redirect_url ) );
				exit;
			}
		}
	}

	/**
	 * Handle content-replacement style restriction.
	 *
	 * @param string $content Post content.
	 * @return string Restricted or original content.
	 */
	public function handle_content_restriction( $content ) {
		if ( ! is_singular() || ! is_main_query() ) {
			return $content;
		}

		$post_id = get_the_ID();
		$lock_id = get_post_meta( $post_id, '_li_single_lock_id', true );

		if ( ! $lock_id ) {
			return $content;
		}

		// Verify term still exists.
		$term = get_term( $lock_id, 'content_lock' );
		if ( ! $term || is_wp_error( $term ) ) {
			return $content;
		}

		$options      = get_option( 'li_settings', array() );
		$block_action = isset( $options['block_action'] ) ? $options['block_action'] : 'replace';

		if ( 'replace' === $block_action ) {
			if ( ! $this->user_has_access( $lock_id ) ) {
				wp_enqueue_style( 'li-style' );

				$lock_message = isset( $options['lock_message'] ) ? $options['lock_message'] : '';

				$output  = '<div class="li-lock-wrapper">';
				$output .= '<div class="li-lock-icon">';
				$output .= '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="48" height="48" fill="currentColor"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg>';
				$output .= '</div>';
				$output .= '<div class="li-lock-message-content">' . wp_kses_post( $lock_message ) . '</div>';
				$output .= '</div>';

				return $output;
			}
		}

		return $content;
	}

	/**
	 * Check if current visitor has access.
	 *
	 * @param int $lock_id Lock term ID.
	 * @return bool True if has access, false otherwise.
	 */
	public function user_has_access( $lock_id ) {
		// Admin bypass.
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}

		// Search engine bot check.
		if ( $this->is_verified_bot( $lock_id ) ) {
			return true;
		}

		// Logged in user access list check.
		if ( ! is_user_logged_in() ) {
			return false;
		}

		$user_id    = get_current_user_id();
		$user_locks = get_user_meta( $user_id, '_wp_user_content_locks', true );

		if ( ! is_array( $user_locks ) ) {
			return false;
		}

		return in_array( (int) $lock_id, $user_locks, true );
	}

	/**
	 * Check if visitor is a verified crawler and lock allows it.
	 *
	 * @param int $lock_id Lock term ID.
	 * @return bool True if verified crawler and bypass active, false otherwise.
	 */
	private function is_verified_bot( $lock_id ) {
		$allow_engines = get_term_meta( $lock_id, '_li_allow_search_engines', true );
		if ( '1' !== $allow_engines ) {
			return false;
		}

		if ( empty( $_SERVER['HTTP_USER_AGENT'] ) || empty( $_SERVER['REMOTE_ADDR'] ) ) {
			return false;
		}

		$user_agent = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );
		$ip         = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );

		// 1. User Agent quick match.
		if ( ! preg_match( '/(Googlebot|Bingbot)/i', $user_agent ) ) {
			return false;
		}

		// 2. Transient cache check.
		$ip_hash       = md5( $ip );
		$transient_key = 'li_bot_val_' . $ip_hash;
		$cached_val    = get_transient( $transient_key );

		if ( 'verified' === $cached_val ) {
			return true;
		} elseif ( 'spoofed' === $cached_val ) {
			return false;
		}

		// 3. Reverse DNS lookup.
		$hostname = gethostbyaddr( $ip );
		if ( ! $hostname || $hostname === $ip ) {
			set_transient( $transient_key, 'spoofed', 12 * HOUR_IN_SECONDS );
			return false;
		}

		// 4. Verify hostname ends with allowed domains.
		$is_valid_host   = false;
		$allowed_domains = array( '.googlebot.com', '.google.com', '.search.msn.com' );
		foreach ( $allowed_domains as $domain ) {
			$len = strlen( $domain );
			if ( substr( strtolower( $hostname ), -$len ) === $domain ) {
				$is_valid_host = true;
				break;
			}
		}

		if ( ! $is_valid_host ) {
			set_transient( $transient_key, 'spoofed', 12 * HOUR_IN_SECONDS );
			return false;
		}

		// 5. Forward DNS lookup to prevent spoofing.
		$forward_ip = gethostbyname( $hostname );
		if ( $forward_ip !== $ip ) {
			set_transient( $transient_key, 'spoofed', 12 * HOUR_IN_SECONDS );
			return false;
		}

		// 6. Cache as verified.
		set_transient( $transient_key, 'verified', 12 * HOUR_IN_SECONDS );
		return true;
	}
}
