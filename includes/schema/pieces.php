<?php
/**
 * Course and Event data, shared by the Yoast and fallback output.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Short description: the excerpt, or the start of the text.
 *
 * @param WP_Post $post Post.
 * @return string
 */
function icisb_schema_description( WP_Post $post ) {
	$text = '' !== $post->post_excerpt ? $post->post_excerpt : wp_trim_words( strip_shortcodes( $post->post_content ), 50, '' );

	return trim( icisb_plain_text( $text ) );
}

/**
 * Add the organisation's parent and contact points.
 *
 * @param array $organization Organization node.
 * @return array
 */
function icisb_schema_enrich_organization( array $organization ) {
	$details = icisb_get_site_details();

	if ( '' !== $details['parent_name'] ) {
		$organization['parentOrganization'] = array(
			'@type' => 'Organization',
			'name'  => $details['parent_name'],
		);
	}

	$phone  = '' !== $details['phone_office'] ? $details['phone_office'] : $details['phone_mobile'];
	$points = array();

	foreach (
		array(
			array( 'customer service', $details['email_general'], $phone ),
			array( 'training enquiries', $details['email_training'], '' ),
		) as list( $type, $email, $telephone )
	) {
		$point = array_filter(
			array(
				'email'     => $email,
				'telephone' => $telephone,
			)
		);

		if ( $point ) {
			$points[] = array(
				'@type'       => 'ContactPoint',
				'contactType' => $type,
			) + $point;
		}
	}

	if ( $points ) {
		$organization['contactPoint'] = $points;
	}

	return $organization;
}

/**
 * Course for a programme.
 *
 * @param WP_Post $post     Programme.
 * @param array   $provider Reference to the organisation.
 * @return array|null
 */
function icisb_schema_course( WP_Post $post, array $provider ) {
	$item = icisb_get_programme( $post->ID );

	if ( ! $item ) {
		return null;
	}

	$course = array_filter(
		array(
			'@type'       => 'Course',
			'@id'         => $item['url'] . '#course',
			'name'        => $item['title'],
			'description' => icisb_schema_description( $post ),
			'url'         => $item['url'],
			'provider'    => $provider,
			'image'       => $item['image_id'] ? (string) wp_get_attachment_url( $item['image_id'] ) : '',
		)
	);

	$amount = $item['fee']['amount'];

	if ( null !== $amount ) {
		$course['offers'] = array(
			array(
				'@type'         => 'Offer',
				'price'         => $amount,
				'priceCurrency' => $item['fee']['currency'],
				'category'      => $amount > 0 ? 'Paid' : 'Free',
			),
		);
	}

	$today = wp_date( 'Y-m-d' );

	foreach ( $item['sessions'] as $session ) {
		if ( '' === $session['end'] || $session['end'] < $today ) {
			continue;
		}

		$instance = array(
			'@type'     => 'CourseInstance',
			'startDate' => $session['start'],
			'endDate'   => $session['end'],
		);

		if ( '' !== $session['mode'] ) {
			$instance['courseMode'] = 'online' === $session['mode'] ? 'Online' : 'Onsite';
		}

		if ( '' !== $session['venue'] && 'online' !== $session['mode'] ) {
			$instance['location'] = array(
				'@type'   => 'Place',
				'name'    => $session['venue'],
				'address' => $session['venue'],
			);
		}

		$course['hasCourseInstance'][] = $instance;
	}

	return $course;
}

/**
 * Event for a post with the event box ticked.
 *
 * @param WP_Post $post      Post.
 * @param array   $organizer Reference to the organisation.
 * @return array|null
 */
function icisb_schema_event( WP_Post $post, array $organizer ) {
	$item = icisb_get_post_event( $post->ID );

	if ( ! $item ) {
		return null;
	}

	$image = (int) get_post_thumbnail_id( $post );
	$event = array_filter(
		array(
			'@type'       => 'Event',
			'@id'         => $item['url'] . '#event',
			'name'        => $item['title'],
			'description' => icisb_schema_description( $post ),
			'url'         => $item['url'],
			'startDate'   => $item['start'],
			'endDate'     => $item['end'],
			'organizer'   => $organizer,
			'image'       => $image && icisb_image_is_approved( $image ) ? (string) wp_get_attachment_url( $image ) : '',
		)
	);

	if ( 'online' === $item['mode'] ) {
		$event['eventAttendanceMode'] = 'https://schema.org/OnlineEventAttendanceMode';
		$event['location']            = array(
			'@type' => 'VirtualLocation',
			'url'   => $item['url'],
		);

		return $event;
	}

	if ( 'physical' === $item['mode'] ) {
		$event['eventAttendanceMode'] = 'https://schema.org/OfflineEventAttendanceMode';
	}

	if ( '' !== $item['venue'] ) {
		$event['location'] = array(
			'@type'   => 'Place',
			'name'    => $item['venue'],
			'address' => $item['venue'],
		);
	}

	return $event;
}

/**
 * The Course or Event for the page being viewed.
 *
 * @param array $organization Reference to the organisation.
 * @return array|null
 */
function icisb_schema_current_piece( array $organization ) {
	$post = is_singular( array( 'icisb_programme', 'post' ) ) ? get_queried_object() : null;

	if ( ! $post instanceof WP_Post || post_password_required( $post ) ) {
		return null;
	}

	return 'icisb_programme' === $post->post_type ? icisb_schema_course( $post, $organization ) : icisb_schema_event( $post, $organization );
}
