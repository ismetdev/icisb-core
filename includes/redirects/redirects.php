<?php
/**
 * 301 redirects for old addresses that would show "not found".
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Option that holds the redirect list. */
const ICISB_REDIRECTS_OPTION = 'icisb_redirects';

// Before WordPress guesses another address for a missing page.
add_action( 'template_redirect', 'icisb_do_redirect', 1 );
add_action( 'add_option_' . ICISB_REDIRECTS_OPTION, 'icisb_purge_cache' );
add_action( 'update_option_' . ICISB_REDIRECTS_OPTION, 'icisb_purge_cache' );

/**
 * One form for a path: leading and trailing slash, lower case.
 *
 * @param string $path Path or full URL.
 * @return string Empty for the home page or nothing.
 */
function icisb_normalise_path( $path ) {
	$path = (string) wp_parse_url( trim( (string) $path ), PHP_URL_PATH );
	$path = preg_replace( '/[\x00-\x20<>"]+/', '', rawurldecode( $path ) );
	// mbstring is optional in PHP.
	$path = trim( function_exists( 'mb_strtolower' ) ? mb_strtolower( $path ) : strtolower( $path ), '/' );

	return '' === $path ? '' : '/' . $path . '/';
}

/**
 * Seed the list once. The targets are proposals, to confirm before launch.
 */
function icisb_seed_redirects() {
	if ( false !== get_option( ICISB_REDIRECTS_OPTION ) ) {
		return;
	}

	$targets = array(
		'/programmes/'           => array( 'artificial-intelligence', 'power-bi', 'occupational-safety-and-health', 'cyber-security', 'blockchain', 'illustrator', 'android-app-development', 'fundamentals-of-digital-marketing', 'finance-for-non-finance-managers', 'cibfl', 'cstp', 'lead-forward-leadership-skills-for-young-professionals-2' ),
		'/'                      => array( 'sample-page' ),
		'/consultancy-projects/' => array( '4794-2' ),
		'/our-people/'           => array( 'list-of-consultants' ),
		'/about/'                => array( 'kod-bidang', 'our-clients/tenaga-nasional-berhad-tnb' ),
	);
	$list    = array();

	foreach ( $targets as $to => $paths ) {
		foreach ( $paths as $from ) {
			$list[] = array(
				'from'    => '/' . $from . '/',
				'to'      => $to,
				'enabled' => true,
			);
		}
	}

	add_option( ICISB_REDIRECTS_OPTION, $list );
}

/**
 * Clean the list. A row with no old path is removed. Safe to run twice.
 *
 * @param mixed $input Raw rows.
 * @return array
 */
function icisb_sanitize_redirects( $input ) {
	$clean = array();

	foreach ( is_array( $input ) ? $input : array() as $row ) {
		if ( ! is_array( $row ) || ! is_string( $row['from'] ?? null ) || ! is_string( $row['to'] ?? null ) ) {
			continue;
		}

		$from = icisb_normalise_path( $row['from'] );
		$to   = trim( $row['to'] );
		// A path on this site, or a full web address.
		$to = str_starts_with( $to, '/' ) && ! str_starts_with( $to, '//' ) ? esc_url_raw( $to ) : esc_url_raw( $to, array( 'http', 'https' ) );

		if ( '' === $from || '' === $to || ! preg_match( '#^(/(?!/)|https?://)#', $to ) ) {
			continue;
		}

		$clean[ $from ] = array(
			'from'    => $from,
			'to'      => $to,
			'enabled' => ! empty( $row['enabled'] ),
		);
	}

	return array_values( $clean );
}

/**
 * Redirect a missing page that is on the list.
 */
function icisb_do_redirect() {
	if ( ! is_404() || empty( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}

	$request = esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) );
	$path    = (string) wp_parse_url( $request, PHP_URL_PATH );
	$home    = rtrim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );

	// A site in a subfolder: match the part after it.
	if ( '' !== $home && str_starts_with( $path, $home . '/' ) ) {
		$path = substr( $path, strlen( $home ) );
	}

	$path = icisb_normalise_path( $path );

	foreach ( (array) get_option( ICISB_REDIRECTS_OPTION, array() ) as $row ) {
		if ( empty( $row['enabled'] ) || $row['from'] !== $path ) {
			continue;
		}

		$relative = str_starts_with( $row['to'], '/' );

		// Never send a page to itself.
		if ( $relative && icisb_normalise_path( $row['to'] ) === $path ) {
			return;
		}

		$target = $relative ? home_url( $row['to'] ) : $row['to'];
		$query  = (string) wp_parse_url( $request, PHP_URL_QUERY );

		if ( '' !== $query && ! str_contains( $target, '?' ) ) {
			$target .= '?' . $query;
		}

		// Only administrators set targets, and they may be on another site.
		wp_redirect( $target, 301, 'ICISB Core' ); // phpcs:ignore WordPress.Security.SafeRedirect
		exit;
	}
}

/**
 * One-time update for version 2: /list-of-consultants/ goes to /our-people/.
 *
 * Only the untouched version 1 rule is changed. A rule an admin edited, disabled
 * or removed is left alone. Runs once.
 */
function icisb_update_redirects_v2() {
	if ( get_option( 'icisb_redirects_v2_done' ) ) {
		return;
	}

	$rows = get_option( ICISB_REDIRECTS_OPTION );

	if ( is_array( $rows ) ) {
		foreach ( $rows as $index => $row ) {
			if ( is_array( $row ) && '/list-of-consultants/' === ( $row['from'] ?? '' ) && '/consultancy-projects/' === ( $row['to'] ?? '' ) && ! empty( $row['enabled'] ) ) {
				$rows[ $index ]['to'] = '/our-people/';
			}
		}

		update_option( ICISB_REDIRECTS_OPTION, $rows );
	}

	update_option( 'icisb_redirects_v2_done', '1' );
}
