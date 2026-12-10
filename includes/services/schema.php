<?php
/**
 * Service and FAQPage schema, added to the Yoast graph. Yoast stays the only SEO
 * plugin: nothing is printed here, the pieces join the one Yoast graph and link
 * to its Organization and WebPage by @id.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'wpseo_schema_graph', 'icisb_service_schema_graph', 20, 2 );

/**
 * The @id of the first graph piece of a type.
 *
 * @param array    $graph    Graph pieces.
 * @param string[] $types    Schema types to look for.
 * @param string   $fallback Value when none is found.
 * @return string
 */
function icisb_schema_find_id( array $graph, array $types, $fallback ) {
	foreach ( $graph as $piece ) {
		if ( ! is_array( $piece ) || empty( $piece['@id'] ) || empty( $piece['@type'] ) ) {
			continue;
		}

		if ( array_intersect( $types, (array) $piece['@type'] ) ) {
			return (string) $piece['@id'];
		}
	}

	return $fallback;
}

/**
 * Pieces for one service. Pure data, so it can be tested without Yoast.
 *
 * @param array  $item         Service item from icisb_get_service().
 * @param string $url          Canonical address of the page.
 * @param string $organization @id of the Organization piece.
 * @param string $webpage      @id of the WebPage piece.
 * @param bool   $with_faq     Add the FAQPage piece.
 * @return array[] Schema pieces.
 */
function icisb_service_schema_pieces( array $item, $url, $organization, $webpage, $with_faq = true ) {
	$service = array(
		'@type'            => 'Service',
		'@id'              => $url . '#service',
		'name'             => $item['title'],
		'url'              => $url,
		'provider'         => array( '@id' => $organization ),
		'areaServed'       => array(
			'@type' => 'Country',
			'name'  => 'Malaysia',
		),
		'mainEntityOfPage' => array( '@id' => $webpage ),
	);

	if ( '' !== $item['summary'] ) {
		$service['description'] = $item['summary'];
	}

	// An offer only when a real amount is set. A quote or no price adds none.
	if ( 'amount' === $item['price']['mode'] ) {
		$service['offers'] = array(
			'@type'         => 'Offer',
			'price'         => (string) $item['price']['amount'],
			'priceCurrency' => 'MYR',
			'url'           => $url,
		);
	}

	$pieces = array( $service );
	$faq    = array();

	foreach ( (array) $item['faq'] as $row ) {
		if ( ! empty( $row['question'] ) && ! empty( $row['answer'] ) ) {
			$faq[] = array(
				'@type'          => 'Question',
				'name'           => wp_strip_all_tags( $row['question'] ),
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => wp_strip_all_tags( $row['answer'] ),
				),
			);
		}
	}

	if ( $with_faq && $faq ) {
		$pieces[] = array(
			'@type'            => 'FAQPage',
			'@id'              => $url . '#faq',
			'mainEntity'       => $faq,
			'mainEntityOfPage' => array( '@id' => $webpage ),
		);
	}

	return $pieces;
}

/**
 * Add the pieces to the Yoast graph on a single service page.
 *
 * @param array  $graph   Yoast graph.
 * @param object $context Yoast context.
 * @return array
 */
function icisb_service_schema_graph( $graph, $context ) {
	if ( ! is_array( $graph ) || ! is_singular( icisb_service_post_types() ) ) {
		return $graph;
	}

	$post = get_queried_object();

	if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status ) {
		return $graph;
	}

	require_once ICISB_CORE_DIR . 'includes/services/query.php';

	$item = icisb_build_service_item( $post );
	$url  = ! empty( $context->canonical ) ? (string) $context->canonical : (string) get_permalink( $post );
	$org  = icisb_schema_find_id( $graph, array( 'Organization' ), trailingslashit( home_url() ) . '#organization' );
	$page = icisb_schema_find_id( $graph, array( 'WebPage', 'ItemPage', 'CollectionPage' ), $url . '#webpage' );

	// A Yoast FAQ block in the page already makes its own FAQPage. No duplicate.
	$with_faq = ! has_block( 'yoast/faq-block', $post );

	return array_merge( $graph, icisb_service_schema_pieces( $item, $url, $org, $page, $with_faq ) );
}
