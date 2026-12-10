<?php
/**
 * Service items for the contract functions icisb_get_service() and
 * icisb_get_services(). Loaded when one of them is called.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/fields.php';
require_once __DIR__ . '/field-types.php';

/**
 * The short type name used in items: consultancy or corporate.
 *
 * @param string $post_type icisb_consultancy or icisb_corporate.
 * @return string
 */
function icisb_service_short_type( $post_type ) {
	return 'icisb_corporate' === $post_type ? 'corporate' : 'consultancy';
}

/**
 * Default button address: the enquiry form with this service chosen.
 *
 * Staff choose the page in the settings. With no page chosen, the button opens
 * the contact page, or the home page when there is no contact page.
 *
 * @param WP_Post $post Service.
 * @return string
 */
function icisb_service_default_cta_url( WP_Post $post ) {
	$corporate = 'icisb_corporate' === $post->post_type;
	$settings  = icisb_get_settings();
	$page_id   = (int) $settings[ $corporate ? 'cta_corporate_page' : 'cta_consult_page' ];
	$page      = $page_id ? get_post( $page_id ) : null;

	if ( ! $page || 'publish' !== $page->post_status ) {
		$page = get_page_by_path( 'contact' );
		$page = $page && 'publish' === $page->post_status ? $page : null;
	}

	$base = $page ? (string) get_permalink( $page ) : home_url( '/' );

	return add_query_arg( 'service', $post->ID, $base ) . ( $corporate ? '#corporate-form' : '#general-form' );
}

/**
 * HTML from an editor field, safe to print and with paragraphs.
 *
 * @param string $html Saved HTML.
 * @return string
 */
function icisb_service_html( $html ) {
	return '' === trim( $html ) ? '' : wpautop( wp_kses_post( $html ) );
}

/**
 * Build the item of a published service.
 *
 * @param WP_Post $post Service.
 * @return array
 */
function icisb_build_service_item( WP_Post $post ) {
	$values  = icisb_service_get_values( $post->ID );
	$known   = array(
		'summary',
		'hero_image',
		'overview',
		'benefits',
		'audience',
		'deliverables',
		'faq',
		'related',
		'price_amount',
		'price_unit',
		'price_quote',
		'cta_text',
		'cta_url',
		'format',
		'duration',
		'extra_content',
	);
	$get     = static function ( $name, $fallback = '' ) use ( $values ) {
		return isset( $values[ $name ] ) ? $values[ $name ] : $fallback;
	};
	$type    = icisb_service_short_type( $post->post_type );
	$image   = (int) $get( 'hero_image', 0 );
	$amount  = '' === $get( 'price_amount' ) ? null : (float) $get( 'price_amount' );
	$related = array();

	foreach ( (array) $get( 'related', array() ) as $related_id ) {
		$other = get_post( $related_id );

		if ( $other && 'publish' === $other->post_status && '' === $other->post_password && in_array( $other->post_type, icisb_service_post_types(), true ) ) {
			$related[] = array(
				'id'    => $other->ID,
				'title' => icisb_plain_text( $other->post_title ),
				'url'   => (string) get_permalink( $other ),
				'type'  => icisb_service_short_type( $other->post_type ),
			);
		}
	}

	// A quote button beats an amount. No amount and no quote means no price.
	$mode = 'none';

	if ( $get( 'price_quote', false ) ) {
		$mode = 'quote';
	} elseif ( null !== $amount ) {
		$mode = 'amount';
	}

	$custom = array();

	foreach ( $values as $name => $value ) {
		if ( ! in_array( $name, $known, true ) ) {
			$custom[ $name ] = $value;
		}
	}

	$item = array(
		'id'            => $post->ID,
		'type'          => $type,
		'title'         => icisb_plain_text( $post->post_title ),
		'url'           => (string) get_permalink( $post ),
		'summary'       => icisb_plain_text( $get( 'summary' ) ),
		'hero_image_id' => $image && icisb_image_is_approved( $image ) ? $image : 0,
		'overview'      => icisb_service_html( (string) $get( 'overview' ) ),
		'benefits'      => $get( 'benefits', array() ),
		'audience'      => icisb_service_html( (string) $get( 'audience' ) ),
		'deliverables'  => $get( 'deliverables', array() ),
		'faq'           => $get( 'faq', array() ),
		'related'       => $related,
		'price'         => array(
			'mode'     => $mode,
			'amount'   => 'amount' === $mode ? $amount : null,
			'currency' => 'MYR',
			'unit'     => 'amount' === $mode ? (string) $get( 'price_unit' ) : '',
		),
		'cta'           => array(
			'text' => '' !== $get( 'cta_text' ) ? (string) $get( 'cta_text' ) : __( 'Enquire Now', 'icisb-core' ),
			'url'  => '' !== $get( 'cta_url' ) ? (string) $get( 'cta_url' ) : icisb_service_default_cta_url( $post ),
		),
		'extra_content' => icisb_service_html( (string) $get( 'extra_content' ) ),
		'custom'        => $custom,
		'is_sample'     => (bool) get_post_meta( $post->ID, '_icisb_sample', true ),
	);

	// Corporate training only.
	if ( 'corporate' === $type ) {
		$item['format']   = array_values( (array) $get( 'format', array() ) );
		$item['duration'] = (string) $get( 'duration' );
	}

	return apply_filters( 'icisb_service_item', $item, $post );
}

/**
 * One published service.
 *
 * @param int $id Service ID.
 * @return array|null
 */
function icisb_query_service( $id ) {
	$post = $id ? get_post( $id ) : null;

	if ( ! $post || ! in_array( $post->post_type, icisb_service_post_types(), true ) || 'publish' !== $post->post_status || '' !== $post->post_password ) {
		return null;
	}

	return icisb_build_service_item( $post );
}

/**
 * Published services, by title or in the order of the ids given.
 *
 * @param array $args type (consultancy, corporate or empty), per_page, paged, ids.
 * @return array List of items.
 */
function icisb_query_services( array $args ) {
	$types = array(
		'consultancy' => array( 'icisb_consultancy' ),
		'corporate'   => array( 'icisb_corporate' ),
	);
	$type  = isset( $args['type'] ) && is_scalar( $args['type'] ) ? (string) $args['type'] : '';
	$ids   = isset( $args['ids'] ) ? array_filter( array_map( 'absint', (array) $args['ids'] ) ) : array();

	$query = array(
		'post_type'      => isset( $types[ $type ] ) ? $types[ $type ] : icisb_service_post_types(),
		'post_status'    => 'publish',
		'has_password'   => false,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'posts_per_page' => 100, // phpcs:ignore WordPress.WP.PostsPerPage
	);

	if ( isset( $args['per_page'] ) && absint( $args['per_page'] ) > 0 ) {
		$query['posts_per_page'] = min( 100, absint( $args['per_page'] ) );
		$query['paged']          = max( 1, absint( $args['paged'] ?? 1 ) );
	}

	if ( isset( $args['ids'] ) ) {
		// An empty list of ids means nothing, not everything.
		if ( ! $ids ) {
			return array();
		}

		$query['post__in'] = $ids;
		$query['orderby']  = 'post__in';
	}

	return array_map( 'icisb_build_service_item', get_posts( $query ) );
}
