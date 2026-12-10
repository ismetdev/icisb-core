<?php
/**
 * Event box on posts.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'add_meta_boxes_post', 'icisb_event_add_meta_box' );
add_action( 'save_post_post', 'icisb_event_save' );

/**
 * Add the box.
 */
function icisb_event_add_meta_box() {
	add_meta_box( 'icisb-event', __( 'Event', 'icisb-core' ), 'icisb_event_meta_box', 'post', 'side' );
}

/**
 * Print the box.
 *
 * @param WP_Post $post Post.
 */
function icisb_event_meta_box( $post ) {
	$meta = static function ( $key ) use ( $post ) {
		return (string) get_post_meta( $post->ID, '_icisb_' . $key, true );
	};

	$fields = array(
		'event_start'        => array( 'date', __( 'Start date', 'icisb-core' ) ),
		'event_end'          => array( 'date', __( 'End date', 'icisb-core' ) ),
		'event_time'         => array( 'text', __( 'Time', 'icisb-core' ) ),
		'event_venue'        => array( 'text', __( 'Venue', 'icisb-core' ) ),
		'event_register_url' => array( 'url', __( 'Registration link (optional)', 'icisb-core' ) ),
	);

	wp_nonce_field( 'icisb_event_save', 'icisb_event_nonce' );
	?>
	<p><label><input type="checkbox" name="icisb_event[is_event]" value="1" <?php checked( $meta( 'is_event' ) ); ?>> <?php esc_html_e( 'This post is an event', 'icisb-core' ); ?></label></p>

	<?php foreach ( $fields as $key => $field ) : ?>
		<p>
			<label for="icisb-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field[1] ); ?></label>
			<input class="widefat" type="<?php echo esc_attr( $field[0] ); ?>" id="icisb-<?php echo esc_attr( $key ); ?>" name="icisb_event[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $meta( $key ) ); ?>">
		</p>
	<?php endforeach; ?>

	<p>
		<label for="icisb-event-mode"><?php esc_html_e( 'Mode', 'icisb-core' ); ?></label>
		<select class="widefat" id="icisb-event-mode" name="icisb_event[event_mode]">
			<option value=""></option>
			<?php foreach ( icisb_event_modes() as $key => $label ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $meta( 'event_mode' ), $key ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</p>
	<p class="description"><?php esc_html_e( 'An event needs a start date. Leave the end date empty for a one-day event.', 'icisb-core' ); ?></p>
	<?php
}

/**
 * Save the box. Values stay when the tick is removed.
 *
 * @param int $post_id Post ID.
 */
function icisb_event_save( $post_id ) {
	if ( ! isset( $_POST['icisb_event_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['icisb_event_nonce'] ), 'icisb_event_save' ) ) {
		return;
	}

	if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	// Each value is cleaned below.
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$in = isset( $_POST['icisb_event'] ) && is_array( $_POST['icisb_event'] ) ? wp_unslash( $_POST['icisb_event'] ) : array();

	$start = icisb_clean_date( $in['event_start'] ?? '' );
	$end   = icisb_clean_date( $in['event_end'] ?? '' );
	$mode  = sanitize_key( $in['event_mode'] ?? '' );

	$values = array(
		'is_event'           => empty( $in['is_event'] ) ? '' : '1',
		'event_start'        => $start,
		'event_end'          => '' !== $end && $end < $start ? $start : $end,
		'event_time'         => sanitize_text_field( $in['event_time'] ?? '' ),
		'event_venue'        => sanitize_text_field( $in['event_venue'] ?? '' ),
		'event_register_url' => esc_url_raw( trim( (string) ( $in['event_register_url'] ?? '' ) ), array( 'http', 'https' ) ),
		'event_mode'         => isset( icisb_event_modes()[ $mode ] ) ? $mode : '',
	);

	foreach ( $values as $key => $value ) {
		update_post_meta( $post_id, '_icisb_' . $key, wp_slash( $value ) );
	}
}
