<?php
/**
 * Reading and deleting entries. Used by the screens, export, privacy and retention.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Entry statuses.
 *
 * @return array Key => label.
 */
function icisb_entry_statuses() {
	return array(
		'new'  => __( 'New', 'icisb-core' ),
		'read' => __( 'Read', 'icisb-core' ),
		'done' => __( 'Done', 'icisb-core' ),
	);
}

/**
 * Query values for a filtered list of entries.
 *
 * @param array $filters form, status, from, to.
 * @return array
 */
function icisb_entry_query_args( array $filters = array() ) {
	$args = array(
		'post_type'   => 'icisb_entry',
		'post_status' => 'private',
		'orderby'     => 'ID',
		'order'       => 'DESC',
		'meta_query'  => array(), // phpcs:ignore WordPress.DB.SlowDBQuery
	);

	$choices = array(
		'form'   => icisb_forms(),
		'status' => icisb_entry_statuses(),
	);

	foreach ( $choices as $key => $allowed ) {
		if ( ! empty( $filters[ $key ] ) && isset( $allowed[ $filters[ $key ] ] ) ) {
			$args['meta_query'][] = array(
				'key'   => '_icisb_' . $key,
				'value' => $filters[ $key ],
			);
		}
	}

	$from = icisb_clean_date( $filters['from'] ?? '' );
	$to   = icisb_clean_date( $filters['to'] ?? '' );

	if ( $from || $to ) {
		$range = array( 'inclusive' => true );

		if ( $from ) {
			$range['after'] = $from . ' 00:00:00';
		}
		if ( $to ) {
			$range['before'] = $to . ' 23:59:59';
		}

		$args['date_query'] = array( $range );
	}

	return $args;
}

/**
 * IDs of entries sent with this email address.
 *
 * @param string $email Email.
 * @param int    $limit Rows per page.
 * @param int    $page  Page.
 * @return int[]
 */
function icisb_entry_ids_by_email( $email, $limit, $page = 1 ) {
	$email = strtolower( trim( $email ) );

	if ( '' === $email ) {
		return array();
	}

	return get_posts(
		array(
			'post_type'      => 'icisb_entry',
			// Every status, so nothing escapes an erase request.
			'post_status'    => array_values( get_post_stati() ),
			'posts_per_page' => $limit,
			'paged'          => $page,
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'fields'         => 'ids',
			'meta_key'       => '_icisb_email', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $email, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
}

/**
 * Labels of every field in all forms, in order.
 *
 * @return array Name => label.
 */
function icisb_entry_field_labels() {
	$labels = array();

	foreach ( array_keys( icisb_forms() ) as $form ) {
		foreach ( icisb_build_form_schema( $form ) as $field ) {
			if ( 'consent' !== $field['name'] && ! isset( $labels[ $field['name'] ] ) ) {
				$labels[ $field['name'] ] = $field['label'];
			}
		}
	}

	return $labels;
}

/**
 * Stored value as staff should read it.
 *
 * @param string $name  Field name.
 * @param string $value Stored value.
 * @return string
 */
function icisb_entry_display_value( $name, $value ) {
	if ( 'programme' === $name && $value ) {
		$title = get_the_title( (int) $value );

		/* translators: %d: programme ID. */
		return $title ? icisb_plain_text( $title ) : sprintf( __( 'Deleted programme %d', 'icisb-core' ), (int) $value );
	}

	if ( 'enquiry_type' === $name ) {
		foreach ( icisb_build_form_schema( 'general' ) as $field ) {
			if ( $name === $field['name'] ) {
				return $field['options'][ $value ] ?? (string) $value;
			}
		}
	}

	return (string) $value;
}

/**
 * Everything held in one entry, as label and value pairs.
 *
 * @param int $id Entry ID.
 * @return array[] Each with label and value.
 */
function icisb_entry_rows( $id ) {
	$meta   = static function ( $key ) use ( $id ) {
		return get_post_meta( $id, '_icisb_' . $key, true );
	};
	$labels = icisb_entry_field_labels();
	$rows   = array(
		array( __( 'Received', 'icisb-core' ), get_the_date( 'Y-m-d H:i', $id ) ),
		array( __( 'Form', 'icisb-core' ), icisb_forms()[ $meta( 'form' ) ] ?? $meta( 'form' ) ),
		array( __( 'Status', 'icisb-core' ), icisb_entry_statuses()[ $meta( 'status' ) ] ?? '' ),
	);

	foreach ( (array) $meta( 'fields' ) as $name => $value ) {
		if ( 'consent' !== $name ) {
			$rows[] = array( $labels[ $name ] ?? $name, icisb_entry_display_value( $name, $value ) );
		}
	}

	$rows[] = array( __( 'Consent given', 'icisb-core' ), $meta( 'consent' ) ? __( 'Yes', 'icisb-core' ) : __( 'No', 'icisb-core' ) );
	$rows[] = array( __( 'Consent time (UTC)', 'icisb-core' ), $meta( 'consent_time' ) );
	$rows[] = array( __( 'Privacy policy at that time', 'icisb-core' ), $meta( 'privacy_url' ) );
	$rows[] = array( __( 'Sent to', 'icisb-core' ), $meta( 'sent_to' ) );
	$rows[] = array( __( 'Mail result', 'icisb-core' ), $meta( 'mail_result' ) );

	return array_map(
		static function ( $row ) {
			return array(
				'label' => $row[0],
				'value' => (string) $row[1],
			);
		},
		$rows
	);
}

/**
 * Permanently delete one entry. Does nothing for other post types.
 *
 * @param int $id Entry ID.
 * @return bool
 */
function icisb_delete_entry( $id ) {
	return 'icisb_entry' === get_post_type( $id ) && (bool) wp_delete_post( $id, true );
}
