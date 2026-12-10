<?php
/**
 * Saving the service fields.
 *
 * Every write needs the box's nonce and the right to edit the post. Each value is
 * cleaned by its field type. The summary and the extra content are the core
 * excerpt and content, so they are cleaned here before the core stores them.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/fields.php';
require_once __DIR__ . '/field-types.php';

foreach ( icisb_service_post_types() as $icisb_service_type ) {
	add_action( 'save_post_' . $icisb_service_type, 'icisb_service_save', 10, 2 );
}

unset( $icisb_service_type );

add_filter( 'wp_insert_post_data', 'icisb_service_filter_post_data', 10, 2 );

/**
 * Whether the request is a save from our box.
 *
 * @return bool
 */
function icisb_service_request_is_ours() {
	return isset( $_POST['icisb_service_nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['icisb_service_nonce'] ) ), 'icisb_service_save' );
}

/**
 * The submitted values of the box, unslashed. Each one is cleaned by its type later.
 *
 * @return array
 */
function icisb_service_posted_values() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the nonce is checked by the caller, and each value is cleaned by its field type.
	return isset( $_POST['icisb_svc'] ) && is_array( $_POST['icisb_svc'] ) ? wp_unslash( $_POST['icisb_svc'] ) : array();
}

/**
 * Clean the excerpt and content, and keep an incomplete service from publishing.
 *
 * @param array $data    Post data, slashed.
 * @param array $postarr Raw post array.
 * @return array
 */
function icisb_service_filter_post_data( $data, $postarr ) {
	if ( ! in_array( $data['post_type'], icisb_service_post_types(), true ) || ! icisb_service_request_is_ours() ) {
		return $data;
	}

	$post_id = isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;

	if ( $post_id && ! current_user_can( 'edit_post', $post_id ) ) {
		return $data;
	}

	$fields = icisb_service_fields( $data['post_type'] );
	$posted = icisb_service_posted_values();
	$values = array();

	foreach ( $fields as $name => $field ) {
		if ( 'excerpt' === $field['storage'] ) {
			$values[ $name ]      = icisb_service_sanitise_value( $field, wp_unslash( $data['post_excerpt'] ) );
			$data['post_excerpt'] = wp_slash( $values[ $name ] );
		} elseif ( 'content' === $field['storage'] ) {
			$values[ $name ]      = icisb_service_sanitise_value( $field, wp_unslash( $data['post_content'] ) );
			$data['post_content'] = wp_slash( $values[ $name ] );
		} else {
			$values[ $name ] = icisb_service_sanitise_value( $field, $posted[ $name ] ?? '', $post_id );
		}
	}

	// A required field that is empty keeps the service from going live.
	$missing = array();

	if ( '' === trim( wp_unslash( $data['post_title'] ) ) ) {
		$missing[] = __( 'Title', 'icisb-core' );
	}

	foreach ( $fields as $name => $field ) {
		if ( $field['required'] && icisb_service_value_is_empty( $values[ $name ] ) ) {
			$missing[] = $field['label'];
		}
	}

	if ( $missing && in_array( $data['post_status'], array( 'publish', 'future' ), true ) ) {
		$data['post_status'] = 'draft';
		set_transient( 'icisb_svc_missing_' . get_current_user_id(), $missing, 5 * MINUTE_IN_SECONDS );
	}

	return $data;
}

/**
 * Save the fields that live in post meta.
 *
 * @param int     $post_id Service ID.
 * @param WP_Post $post    Service.
 */
function icisb_service_save( $post_id, $post ) {
	if ( ! icisb_service_request_is_ours() || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$posted = icisb_service_posted_values();

	foreach ( icisb_service_fields( $post->post_type ) as $name => $field ) {
		// The excerpt and content were cleaned above, and the core stores them.
		if ( 'meta' !== $field['storage'] ) {
			continue;
		}

		icisb_service_store_value( $post_id, $field, icisb_service_sanitise_value( $field, $posted[ $name ] ?? '', $post_id ) );
	}
}
