<?php
/**
 * Lightweight IP rate limiter backed by WordPress transients.
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Throttles public registration and check-in endpoints per client IP.
 */
final class Penalis_Event_Rate_Limiter {

	/**
	 * Check and consume one rate-limit slot.
	 *
	 * @param string $bucket         Logical action (`register`, `checkin`).
	 * @param int    $limit          Max requests in window.
	 * @param int    $window_seconds Window duration in seconds.
	 * @return bool True when allowed, false when rate-limited.
	 */
	public static function hit( $bucket, $limit, $window_seconds ) {
		$ip  = self::client_ip();
		$key = 'penalis_event_rl_' . md5( $bucket . '|' . $ip );
		$now = time();
		$row = get_transient( $key );

		if ( ! is_array( $row ) || ! isset( $row['count'], $row['until'] ) || (int) $row['until'] <= $now ) {
			$row = array(
				'count' => 0,
				'until' => $now + max( 1, (int) $window_seconds ),
			);
		}

		if ( (int) $row['count'] >= (int) $limit ) {
			return false;
		}

		++$row['count'];
		set_transient( $key, $row, max( 1, (int) $row['until'] - $now ) );

		return true;
	}

	/**
	 * Resolve client IP from REMOTE_ADDR, honoring proxy headers only when
	 * REMOTE_ADDR belongs to the configured trusted proxy list.
	 *
	 * @return string
	 */
	public static function client_ip() {
		$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$cf_ip  = isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) : '';
		$xff    = isset( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) : '';

		$trusted = '';
		if ( class_exists( 'Penalis_Event_Schema' ) ) {
			$settings = Penalis_Event_Schema::settings();
			$trusted  = (string) ( $settings['trusted_proxies'] ?? '' );
		}

		return Penalis_Event_Policy::resolve_client_ip( $remote, $cf_ip, $xff, $trusted );
	}
}
