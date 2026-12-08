<?php
/**
 * Schema when Yoast is not active.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_head', 'icisb_schema_fallback' );

/**
 * Print one block with the Course or Event and a basic Organization.
 */
function icisb_schema_fallback() {
	// Checked now, because Yoast loads after this plugin.
	if ( defined( 'WPSEO_VERSION' ) ) {
		return;
	}

	$id    = home_url( '/#organization' );
	$piece = icisb_schema_current_piece( array( '@id' => $id ) );

	if ( ! $piece ) {
		return;
	}

	$organization = icisb_schema_enrich_organization(
		array(
			'@type' => 'Organization',
			'@id'   => $id,
			'name'  => icisb_get_site_details()['company_name'],
			'url'   => home_url( '/' ),
		)
	);

	$data = array(
		'@context' => 'https://schema.org',
		'@graph'   => array( $organization, $piece ),
	);

	// JSON_HEX_TAG stops text closing the script tag.
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
