<?php
/**
 * [icisb_services] shortcode.
 *
 * Attributes: type (consultancy, corporate or empty for both), limit.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/helpers.php';

/**
 * Build the output of the shortcode.
 *
 * @param array|string $atts Attributes.
 * @return string Empty when there are no services.
 */
function icisb_render_services( $atts ) {
	$atts = shortcode_atts(
		array(
			'type'  => '',
			'limit' => '6',
		),
		$atts,
		'icisb_services'
	);

	$type  = sanitize_key( $atts['type'] );
	$items = icisb_get_services(
		array(
			'type'     => in_array( $type, array( 'consultancy', 'corporate' ), true ) ? $type : '',
			'per_page' => icisb_number_attribute( $atts['limit'], 6, 48 ),
		)
	);

	if ( ! $items ) {
		return '';
	}

	$cards = '';

	foreach ( $items as $item ) {
		$cards .= icisb_get_template( 'services/card.php', $item );
	}

	return icisb_get_template( 'services/list.php', array( 'cards' => $cards ) );
}
