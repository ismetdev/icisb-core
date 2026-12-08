<?php
/**
 * Lets staff without post permissions edit and delete their own uploads.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'map_meta_cap', 'icisb_own_upload_caps', 10, 4 );

/**
 * For your own upload, require icisb_manage_own_uploads instead of post permissions.
 *
 * @param string[] $caps    Capabilities WordPress requires.
 * @param string   $cap     Capability being checked.
 * @param int      $user_id User.
 * @param array    $args    First item is the post ID.
 * @return string[]
 */
function icisb_own_upload_caps( $caps, $cap, $user_id, $args ) {
	if ( ! in_array( $cap, array( 'edit_post', 'delete_post' ), true ) || empty( $args[0] ) ) {
		return $caps;
	}

	$post = get_post( $args[0] );

	if ( $post && 'attachment' === $post->post_type && (int) $post->post_author === (int) $user_id && user_can( $user_id, 'icisb_manage_own_uploads' ) ) {
		return array( 'icisb_manage_own_uploads' );
	}

	return $caps;
}
