<?php
/**
 * Image approval, and its removal when an approved file changes.
 *
 * Loads on every request, so no editing route can skip the removal rule.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'attachment_fields_to_edit', 'icisb_approval_field', 10, 2 );
add_filter( 'attachment_fields_to_save', 'icisb_approval_save', 10, 2 );
add_filter( 'manage_media_columns', 'icisb_approval_column_head' );
add_action( 'manage_media_custom_column', 'icisb_approval_column', 10, 2 );
add_filter( 'bulk_actions-upload', 'icisb_approval_bulk_actions' );
add_filter( 'handle_bulk_actions-upload', 'icisb_approval_bulk_approve', 10, 3 );
add_action( 'admin_notices', 'icisb_approval_bulk_notice' );

add_action( 'added_post_meta', 'icisb_approval_meta_changed', 10, 4 );
add_action( 'updated_post_meta', 'icisb_approval_meta_changed', 10, 4 );
add_action( 'deleted_post_meta', 'icisb_approval_meta_changed', 10, 4 );
add_filter( 'wp_update_attachment_metadata', 'icisb_approval_check_metadata', 10, 2 );

/**
 * Whether the attachment is an image.
 *
 * @param int $id Attachment ID.
 * @return bool
 */
function icisb_is_image_attachment( $id ) {
	return str_starts_with( (string) get_post_mime_type( $id ), 'image/' );
}

/**
 * Fingerprint of the file as it is now.
 *
 * @param int $id Attachment ID.
 * @return string Empty when the file is missing.
 */
function icisb_file_hash( $id ) {
	$file = get_attached_file( $id );

	return $file && is_file( $file ) ? (string) md5_file( $file ) : '';
}

/**
 * Remember which file was approved.
 *
 * @param int $id Attachment ID.
 */
function icisb_remember_approved_file( $id ) {
	$hash = $id ? icisb_file_hash( $id ) : '';

	if ( '' !== $hash ) {
		update_post_meta( $id, '_icisb_file_hash', $hash );
	}
}

/**
 * Remove approval if the approved file was cropped, rotated or replaced.
 * An approver's own edit stays approved.
 *
 * @param int $id Attachment ID.
 */
function icisb_check_approved_file( $id ) {
	$approved = (string) get_post_meta( $id, '_icisb_file_hash', true );
	$current  = icisb_file_hash( $id );

	if ( '' === $approved || '' === $current || $approved === $current ) {
		return;
	}

	if ( current_user_can( 'icisb_approve' ) ) {
		icisb_remember_approved_file( $id );
		return;
	}

	delete_post_meta( $id, '_icisb_approved' );

	$partners = get_posts(
		array(
			'post_type'      => 'icisb_partner',
			'post_status'    => 'any',
			'posts_per_page' => -1, // phpcs:ignore WordPress.WP.PostsPerPage
			'fields'         => 'ids',
			'meta_key'       => '_icisb_logo_id', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $id, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);

	foreach ( $partners as $partner ) {
		delete_post_meta( $partner, '_icisb_logo_approved' );
	}
}

/**
 * Runs when WordPress or a plugin saves new image details.
 *
 * @param array $data Metadata, returned unchanged.
 * @param int   $id   Attachment ID.
 * @return array
 */
function icisb_approval_check_metadata( $data, $id ) {
	icisb_check_approved_file( $id );

	return $data;
}

/**
 * React to changes in approval and file data.
 *
 * @param int|int[] $meta_id Meta row ID.
 * @param int       $post_id Post ID.
 * @param string    $key     Meta key.
 * @param mixed     $value   Meta value.
 */
function icisb_approval_meta_changed( $meta_id, $post_id, $key, $value = '' ) {
	$removed = 'deleted_post_meta' === current_action();

	if ( '_wp_attached_file' === $key && ! $removed ) {
		icisb_check_approved_file( $post_id );
	} elseif ( '_icisb_approved' === $key ) {
		if ( ! $removed && $value ) {
			icisb_remember_approved_file( $post_id );
		}
		icisb_purge_cache();
	} elseif ( in_array( $key, array( '_icisb_logo_id', '_icisb_logo_approved' ), true ) && ! $removed && get_post_meta( $post_id, '_icisb_logo_approved', true ) ) {
		icisb_remember_approved_file( (int) get_post_meta( $post_id, '_icisb_logo_id', true ) );
	}
}

/**
 * Tick box on the image screen, for approvers only.
 *
 * @param array   $fields Form fields.
 * @param WP_Post $post   Attachment.
 * @return array
 */
function icisb_approval_field( $fields, $post ) {
	if ( ! current_user_can( 'icisb_approve' ) || ! icisb_is_image_attachment( $post->ID ) ) {
		return $fields;
	}

	$name = 'attachments[' . (int) $post->ID . '][icisb_approved]';

	// The hidden 0 is what gets sent when the box is cleared.
	$fields['icisb_approved'] = array(
		'label' => __( 'Approved for website', 'icisb-core' ),
		'input' => 'html',
		'html'  => '<input type="hidden" name="' . esc_attr( $name ) . '" value="0">'
			. '<input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . checked( icisb_image_is_approved( $post->ID ), true, false ) . '>',
	);

	return $fields;
}

/**
 * Save the tick. WordPress has already checked the nonce.
 *
 * @param array $post   Attachment data, returned unchanged.
 * @param array $fields Submitted fields.
 * @return array
 */
function icisb_approval_save( $post, $fields ) {
	if ( isset( $fields['icisb_approved'] ) && current_user_can( 'icisb_approve' ) && icisb_is_image_attachment( $post['ID'] ) ) {
		update_post_meta( $post['ID'], '_icisb_approved', '1' === $fields['icisb_approved'] ? '1' : '' );
	}

	return $post;
}

/**
 * Column in the Media list.
 *
 * @param array $columns Columns.
 * @return array
 */
function icisb_approval_column_head( $columns ) {
	$columns['icisb_approved'] = __( 'Approved', 'icisb-core' );

	return $columns;
}

/**
 * Print one cell.
 *
 * @param string $column Column key.
 * @param int    $id     Attachment ID.
 */
function icisb_approval_column( $column, $id ) {
	if ( 'icisb_approved' === $column && icisb_is_image_attachment( $id ) ) {
		echo esc_html( icisb_image_is_approved( $id ) ? __( 'Yes', 'icisb-core' ) : __( 'No', 'icisb-core' ) );
	}
}

/**
 * Offer "Approve" to approvers.
 *
 * @param array $actions Bulk actions.
 * @return array
 */
function icisb_approval_bulk_actions( $actions ) {
	if ( current_user_can( 'icisb_approve' ) ) {
		$actions['icisb_approve'] = __( 'Approve', 'icisb-core' );
	}

	return $actions;
}

/**
 * Approve the chosen images. WordPress has already checked the nonce.
 *
 * @param string $redirect Return address.
 * @param string $action   Action.
 * @param int[]  $ids      Attachment IDs.
 * @return string
 */
function icisb_approval_bulk_approve( $redirect, $action, $ids ) {
	if ( 'icisb_approve' !== $action || ! current_user_can( 'icisb_approve' ) ) {
		return $redirect;
	}

	$count = 0;

	foreach ( array_map( 'absint', $ids ) as $id ) {
		if ( icisb_is_image_attachment( $id ) ) {
			update_post_meta( $id, '_icisb_approved', '1' );
			++$count;
		}
	}

	return add_query_arg( 'icisb_images_approved', $count, $redirect );
}

/**
 * Say how many were approved.
 */
function icisb_approval_bulk_notice() {
	// Only prints a number.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$count = isset( $_GET['icisb_images_approved'] ) ? absint( $_GET['icisb_images_approved'] ) : 0;

	if ( $count && 'upload' === get_current_screen()->id ) {
		/* translators: %d: number of images. */
		printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html( sprintf( _n( '%d image approved.', '%d images approved.', $count, 'icisb-core' ), $count ) ) );
	}
}
