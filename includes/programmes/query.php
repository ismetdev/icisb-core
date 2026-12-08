<?php
/**
 * Programme data.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Delivery modes.
 *
 * @return array Key => label.
 */
function icisb_programme_modes() {
	return array(
		'physical' => __( 'Physical', 'icisb-core' ),
		'online'   => __( 'Online', 'icisb-core' ),
		'in-house' => __( 'In-House', 'icisb-core' ),
	);
}

/**
 * Saved sessions, dated ones first in date order.
 *
 * @param int $id Programme ID.
 * @return array
 */
function icisb_programme_sessions( $id ) {
	$sessions = get_post_meta( $id, '_icisb_sessions', true );

	return is_array( $sessions ) ? $sessions : array();
}

/**
 * First session that has not ended.
 *
 * @param array $sessions Sessions in date order.
 * @return array|null
 */
function icisb_next_session( array $sessions ) {
	$today = wp_date( 'Y-m-d' );

	foreach ( $sessions as $session ) {
		if ( '' !== $session['end'] && $session['end'] >= $today ) {
			return $session;
		}
	}

	return null;
}

/**
 * Ticked as open, and the closing date has not passed.
 *
 * @param int $id Programme ID.
 * @return bool
 */
function icisb_programme_registration_open( $id ) {
	if ( ! get_post_meta( $id, '_icisb_reg_open', true ) ) {
		return false;
	}

	$closes = (string) get_post_meta( $id, '_icisb_reg_closes', true );

	return '' === $closes || $closes >= wp_date( 'Y-m-d' );
}

/**
 * Stored text without tags or entities. The theme escapes it.
 *
 * @param string $text Stored text.
 * @return string
 */
function icisb_plain_text( $text ) {
	return html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
}

/**
 * First term of a programme.
 *
 * @param int    $id       Programme ID.
 * @param string $taxonomy Taxonomy.
 * @return array Keys slug and name, empty strings when none.
 */
function icisb_programme_term( $id, $taxonomy ) {
	$terms = get_the_terms( $id, $taxonomy );
	$term  = is_array( $terms ) ? reset( $terms ) : null;

	return array(
		'slug' => $term ? $term->slug : '',
		'name' => $term ? icisb_plain_text( $term->name ) : '',
	);
}

/**
 * Build one programme item.
 *
 * @param WP_Post $post Published programme.
 * @return array
 */
function icisb_build_programme_item( WP_Post $post ) {
	$id       = $post->ID;
	$sessions = icisb_programme_sessions( $id );
	$fee      = (string) get_post_meta( $id, '_icisb_fee_amount', true );
	$brochure = (int) get_post_meta( $id, '_icisb_brochure_id', true );
	$image    = (int) get_post_thumbnail_id( $id );
	$lines    = preg_split( '/\R/', (string) get_post_meta( $id, '_icisb_objectives', true ) );

	$item = array(
		'id'                => $id,
		'title'             => icisb_plain_text( $post->post_title ),
		'url'               => (string) get_permalink( $post ),
		'summary'           => icisb_plain_text( $post->post_excerpt ),
		'category'          => icisb_programme_term( $id, 'icisb_prog_cat' ),
		'type'              => icisb_programme_term( $id, 'icisb_prog_type' ),
		'modes'             => array_values( array_filter( (array) get_post_meta( $id, '_icisb_modes', true ) ) ),
		'hrd_claimable'     => (bool) get_post_meta( $id, '_icisb_hrd', true ),
		'duration'          => (string) get_post_meta( $id, '_icisb_duration', true ),
		'fee'               => array(
			'amount'   => '' === $fee ? null : (float) $fee,
			'currency' => 'MYR',
			'note'     => (string) get_post_meta( $id, '_icisb_fee_note', true ),
		),
		'sessions'          => $sessions,
		'next_session'      => icisb_next_session( $sessions ),
		'objectives'        => array_values( array_filter( array_map( 'trim', $lines ), 'strlen' ) ),
		'registration_open' => icisb_programme_registration_open( $id ),
		'register_url'      => add_query_arg( 'programme', $id, home_url( '/register/' ) ),
		'brochure_url'      => $brochure ? (string) wp_get_attachment_url( $brochure ) : '',
		'image_id'          => $image && icisb_image_is_approved( $image ) ? $image : 0,
		'is_sample'         => (bool) get_post_meta( $id, '_icisb_sample', true ),
	);

	return apply_filters( 'icisb_programme_item', $item );
}

/**
 * Published programmes without a password.
 *
 * @param array $extra Extra query values.
 * @return WP_Post[]
 */
function icisb_published_programmes( array $extra = array() ) {
	return get_posts(
		array_merge(
			array(
				'post_type'      => 'icisb_programme',
				'post_status'    => 'publish',
				'has_password'   => false,
				'posts_per_page' => -1, // phpcs:ignore WordPress.WP.PostsPerPage
				'orderby'        => 'title',
				'order'          => 'ASC',
			),
			$extra
		)
	);
}

/**
 * Months (Y-m) that a session covers from today on.
 *
 * @param array $session Session.
 * @return string[]
 */
function icisb_session_months( array $session ) {
	$today = wp_date( 'Y-m-d' );

	if ( '' === $session['end'] || $session['end'] < $today ) {
		return array();
	}

	$month  = new DateTimeImmutable( substr( max( $session['start'], $today ), 0, 7 ) . '-01' );
	$last   = substr( $session['end'], 0, 7 );
	$months = array();

	// The limit guards against a mistyped end year.
	for ( $i = 0; $i < 24; $i++ ) {
		$key = $month->format( 'Y-m' );

		if ( $key > $last ) {
			break;
		}

		$months[] = $key;
		$month    = $month->modify( '+1 month' );
	}

	return $months;
}

/**
 * Filter, order and page the programmes. Filtering runs in PHP because
 * sessions and dates are lists, and the site has few programmes.
 *
 * @param array $args See the integration contract.
 * @return array Keys items, total, pages.
 */
function icisb_query_programmes( array $args ) {
	$value = static function ( $key ) use ( $args ) {
		return isset( $args[ $key ] ) && is_scalar( $args[ $key ] ) ? (string) $args[ $key ] : '';
	};

	$query = array();

	$by_term = array(
		'category' => 'icisb_prog_cat',
		'type'     => 'icisb_prog_type',
	);

	foreach ( $by_term as $key => $taxonomy ) {
		if ( '' !== $value( $key ) ) {
			$query['tax_query'][] = array(
				'taxonomy' => $taxonomy,
				'field'    => 'slug',
				'terms'    => sanitize_title( $value( $key ) ),
			);
		}
	}

	if ( '' !== $value( 'search' ) ) {
		$query['s'] = sanitize_text_field( $value( 'search' ) );
	}

	$mode  = $value( 'mode' );
	$month = $value( 'month' );
	$found = array();

	foreach ( icisb_published_programmes( $query ) as $post ) {
		$sessions = icisb_programme_sessions( $post->ID );

		if ( '' !== $mode && ! in_array( $mode, (array) get_post_meta( $post->ID, '_icisb_modes', true ), true ) ) {
			continue;
		}
		if ( '' !== $month && ! in_array( $month, array_merge( array(), ...array_map( 'icisb_session_months', $sessions ) ), true ) ) {
			continue;
		}
		if ( ! empty( $args['featured'] ) && ! get_post_meta( $post->ID, '_icisb_featured', true ) ) {
			continue;
		}
		if ( ! empty( $args['open_only'] ) && ! icisb_programme_registration_open( $post->ID ) ) {
			continue;
		}

		$next    = icisb_next_session( $sessions );
		$found[] = array( $next ? $next['start'] : '9999', $post );
	}

	// Soonest first. The sort is stable, so title order holds within a date.
	usort(
		$found,
		static function ( $a, $b ) {
			return strcmp( $a[0], $b[0] );
		}
	);

	$total    = count( $found );
	$per_page = (int) $value( 'per_page' );
	$pages    = $total ? 1 : 0;

	if ( $per_page > 0 ) {
		$pages = (int) ceil( $total / $per_page );
		$found = array_slice( $found, ( max( 1, (int) $value( 'paged' ) ) - 1 ) * $per_page, $per_page );
	}

	return array(
		'items' => array_map( 'icisb_build_programme_item', array_column( $found, 1 ) ),
		'total' => $total,
		'pages' => $pages,
	);
}

/**
 * Values for the filter controls.
 *
 * @return array
 */
function icisb_programme_filters() {
	$options = array();

	$lists = array(
		'categories' => 'icisb_prog_cat',
		'types'      => 'icisb_prog_type',
	);

	foreach ( $lists as $key => $taxonomy ) {
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
			)
		);

		$options[ $key ] = array();

		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$options[ $key ][] = array(
				'slug' => $term->slug,
				'name' => icisb_plain_text( $term->name ),
			);
		}
	}

	$options['modes'] = array();

	foreach ( icisb_programme_modes() as $slug => $name ) {
		$options['modes'][] = compact( 'slug', 'name' );
	}

	$months = array();

	foreach ( icisb_published_programmes() as $post ) {
		foreach ( icisb_programme_sessions( $post->ID ) as $session ) {
			$months = array_merge( $months, icisb_session_months( $session ) );
		}
	}

	$months = array_unique( $months );
	sort( $months );

	$options['months'] = $months;

	return $options;
}
