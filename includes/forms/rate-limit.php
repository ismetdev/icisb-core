<?php
/**
 * Submissions allowed per hour for each visitor. The IP is stored only as a hash.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Count this attempt unless the visitor is already at the limit.
 *
 * @param string $bucket What is counted: send or result.
 * @param int    $limit  Per hour. 0 uses the setting.
 * @return bool False when over the limit.
 */
function icisb_rate_limit_take( $bucket = 'send', $limit = 0 ) {
	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key  = 'icisb_rate_' . $bucket . '_' . substr( hash_hmac( 'sha256', $ip, wp_salt() ), 0, 32 );
	$hits = array_filter(
		(array) get_transient( $key ),
		static function ( $time ) {
			return is_int( $time ) && $time > time() - HOUR_IN_SECONDS;
		}
	);

	if ( count( $hits ) >= ( $limit ? $limit : (int) icisb_get_settings()['rate_limit'] ) ) {
		return false;
	}

	$hits[] = time();
	set_transient( $key, array_values( $hits ), HOUR_IN_SECONDS );

	return true;
}
