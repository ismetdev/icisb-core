<?php
/**
 * Adds to Yoast's schema graph. Never prints a second Organization.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'wpseo_schema_organization', 'icisb_schema_enrich_organization' );
add_filter( 'wpseo_schema_graph', 'icisb_yoast_graph' );

/**
 * Add the Course or Event, linked to Yoast's Organization.
 *
 * @param array $graph Yoast graph.
 * @return array
 */
function icisb_yoast_graph( $graph ) {
	// Without a Yoast Organization, name the company inside the piece.
	$organization = array(
		'@type' => 'Organization',
		'name'  => icisb_get_site_details()['company_name'],
	);

	foreach ( $graph as $node ) {
		if ( ! empty( $node['@id'] ) && in_array( 'Organization', (array) ( $node['@type'] ?? array() ), true ) ) {
			$organization = array( '@id' => $node['@id'] );
			break;
		}
	}

	$piece = icisb_schema_current_piece( $organization );

	if ( $piece ) {
		$graph[] = $piece;
	}

	return $graph;
}
