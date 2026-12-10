<?php
/**
 * [icisb_programmes] shortcode.
 *
 * Attributes: featured, filters, per_page, category, type, mode, view_all.
 * Filters work as a plain GET form with prog_ values in the address, so the page
 * stays cacheable and works without JavaScript.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/helpers.php';

/**
 * Filters chosen in the address. The prog_ prefix avoids WordPress query variables.
 *
 * @return array Only the filters that are set and valid: category, month, mode, type.
 */
function icisb_programme_request_filters() {
	$filters = array();

	foreach ( array( 'category', 'month', 'mode', 'type' ) as $key ) {
		// Public, read-only filtering. No nonce, so pages stay cacheable.
		$value = isset( $_GET[ 'prog_' . $key ] ) && is_string( $_GET[ 'prog_' . $key ] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			? sanitize_title( wp_unslash( $_GET[ 'prog_' . $key ] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			: '';

		if ( '' === $value ) {
			continue;
		}

		if ( 'month' === $key && ! preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', $value ) ) {
			continue;
		}

		if ( 'mode' === $key && ! isset( icisb_programme_modes()[ $value ] ) ) {
			continue;
		}

		$filters[ $key ] = $value;
	}

	return $filters;
}

/**
 * The session a card describes.
 *
 * @param array  $item  Programme item.
 * @param string $month Filtered month as Y-m, or empty.
 * @return array|null The first session starting in that month, else the next session.
 */
function icisb_card_session( array $item, $month ) {
	if ( $month ) {
		foreach ( $item['sessions'] as $session ) {
			if ( 0 === strpos( $session['start'], $month ) ) {
				return $session;
			}
		}
	}

	return $item['next_session'];
}

/**
 * Address of the programmes page.
 *
 * @return string
 */
function icisb_programmes_page_url() {
	$page = get_page_by_path( 'programmes' );

	return $page ? (string) get_permalink( $page ) : home_url( '/programmes/' );
}

/**
 * Build the output of the shortcode.
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function icisb_render_programmes( $atts ) {
	static $instance = 0;

	++$instance;

	$atts = shortcode_atts(
		array(
			'featured' => '0',
			'filters'  => '0',
			'per_page' => '8',
			'category' => '',
			'type'     => '',
			'mode'     => '',
			'view_all' => '0',
		),
		$atts,
		'icisb_programmes'
	);

	$show_filters = icisb_flag( $atts['filters'] );
	$view_all     = icisb_flag( $atts['view_all'] );
	$per_page     = icisb_number_attribute( $atts['per_page'], 8, 48 );
	$modes        = icisb_programme_modes();

	// Fixed values from the attributes.
	$query = array();

	foreach ( array( 'category', 'type' ) as $key ) {
		if ( '' !== sanitize_title( $atts[ $key ] ) ) {
			$query[ $key ] = sanitize_title( $atts[ $key ] );
		}
	}

	if ( isset( $modes[ sanitize_title( $atts['mode'] ) ] ) ) {
		$query['mode'] = sanitize_title( $atts['mode'] );
	}

	if ( icisb_flag( $atts['featured'] ) ) {
		$query['featured'] = true;
	}

	// Visitor choices replace the fixed values, only when the filters are shown.
	$chosen = $show_filters ? icisb_programme_request_filters() : array();

	// Public, read-only paging. No nonce, so pages stay cacheable.
	$page = ! $view_all && isset( $_GET['prog_page'] ) ? max( 1, absint( $_GET['prog_page'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	$result = icisb_get_programmes(
		$chosen + $query + array(
			'per_page' => $per_page,
			'paged'    => $page,
		)
	);

	// Nothing to show and nothing chosen: print nothing.
	if ( ! $result['items'] && ! $chosen ) {
		return '';
	}

	$base = icisb_current_page_url();

	foreach ( $chosen as $key => $value ) {
		$base = add_query_arg( 'prog_' . $key, $value, $base );
	}

	return icisb_get_template(
		'programmes/list.php',
		array(
			'id'           => 'icisb-programmes-' . $instance,
			'items'        => $result['items'],
			'total'        => (int) $result['total'],
			'pages'        => (int) $result['pages'],
			'page'         => $page,
			'paginate'     => ! $view_all,
			'show_filters' => $show_filters,
			'chosen'       => $chosen,
			'month'        => isset( $chosen['month'] ) ? $chosen['month'] : '',
			'options'      => $show_filters ? icisb_get_programme_filter_options() : array(),
			'action'       => icisb_current_page_url(),
			'base_url'     => $base,
			'view_all_url' => $view_all ? icisb_programmes_page_url() : '',
		)
	);
}
