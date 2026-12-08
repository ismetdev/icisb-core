<?php
/**
 * Programme details box.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'add_meta_boxes_icisb_programme', 'icisb_programme_add_meta_box' );
add_action( 'save_post_icisb_programme', 'icisb_programme_save' );
add_action( 'admin_enqueue_scripts', 'icisb_programme_assets' );

/**
 * Add the box.
 */
function icisb_programme_add_meta_box() {
	add_meta_box( 'icisb-programme', __( 'Programme details', 'icisb-core' ), 'icisb_programme_meta_box', 'icisb_programme', 'normal', 'high' );
}

/**
 * Scripts and styles for the programme edit screen only.
 *
 * @param string $hook Admin page.
 */
function icisb_programme_assets( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || 'icisb_programme' !== get_current_screen()->post_type ) {
		return;
	}

	wp_enqueue_media();
	wp_enqueue_style( 'icisb-admin', plugins_url( 'assets/css/admin.css', ICISB_CORE_FILE ), array(), filemtime( ICISB_CORE_DIR . 'assets/css/admin.css' ) );
	wp_enqueue_script( 'icisb-admin', plugins_url( 'assets/js/admin.js', ICISB_CORE_FILE ), array(), filemtime( ICISB_CORE_DIR . 'assets/js/admin.js' ), true );
	wp_localize_script(
		'icisb-admin',
		'icisbAdmin',
		array( 'chooseBrochure' => __( 'Choose brochure (PDF)', 'icisb-core' ) )
	);
}

/**
 * One session row.
 *
 * @param int|string $index   Row number, or a placeholder for the script.
 * @param array      $session Session values.
 */
function icisb_programme_session_row( $index, array $session ) {
	$name = 'icisb[sessions][' . $index . ']';
	?>
	<tr>
		<td><input type="date" name="<?php echo esc_attr( $name ); ?>[start]" value="<?php echo esc_attr( $session['start'] ?? '' ); ?>" aria-label="<?php esc_attr_e( 'Start date', 'icisb-core' ); ?>"></td>
		<td><input type="date" name="<?php echo esc_attr( $name ); ?>[end]" value="<?php echo esc_attr( $session['end'] ?? '' ); ?>" aria-label="<?php esc_attr_e( 'End date', 'icisb-core' ); ?>"></td>
		<td><input type="text" class="widefat" name="<?php echo esc_attr( $name ); ?>[venue]" value="<?php echo esc_attr( $session['venue'] ?? '' ); ?>" aria-label="<?php esc_attr_e( 'Venue', 'icisb-core' ); ?>"></td>
		<td>
			<select name="<?php echo esc_attr( $name ); ?>[mode]" aria-label="<?php esc_attr_e( 'Mode', 'icisb-core' ); ?>">
				<option value=""></option>
				<?php foreach ( icisb_programme_modes() as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $session['mode'] ?? '', $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</td>
		<td><button type="button" class="button-link icisb-remove-row"><?php esc_html_e( 'Remove', 'icisb-core' ); ?></button></td>
	</tr>
	<?php
}

/**
 * Print the box.
 *
 * @param WP_Post $post Programme.
 */
function icisb_programme_meta_box( $post ) {
	$meta = static function ( $key ) use ( $post ) {
		return get_post_meta( $post->ID, '_icisb_' . $key, true );
	};

	$modes    = (array) $meta( 'modes' );
	$sessions = icisb_programme_sessions( $post->ID );
	$brochure = (int) $meta( 'brochure_id' );

	wp_nonce_field( 'icisb_programme_save', 'icisb_programme_nonce' );
	?>
	<div class="icisb-box">
		<?php
		foreach ( array( 'icisb_prog_cat' => __( 'Category', 'icisb-core' ), 'icisb_prog_type' => __( 'Training type', 'icisb-core' ) ) as $taxonomy => $label ) :
			$current = wp_get_object_terms( $post->ID, $taxonomy, array( 'fields' => 'ids' ) );
			?>
			<p>
				<label for="<?php echo esc_attr( $taxonomy ); ?>"><?php echo esc_html( $label ); ?></label>
				<?php
				wp_dropdown_categories(
					array(
						'taxonomy'          => $taxonomy,
						'name'              => 'icisb[' . $taxonomy . ']',
						'id'                => $taxonomy,
						'selected'          => $current ? (int) $current[0] : 0,
						'hide_empty'        => false,
						'hierarchical'      => true,
						'show_option_none'  => __( 'None', 'icisb-core' ),
						'option_none_value' => 0,
					)
				);
				?>
			</p>
		<?php endforeach; ?>

		<fieldset>
			<legend><?php esc_html_e( 'Modes', 'icisb-core' ); ?></legend>
			<?php foreach ( icisb_programme_modes() as $key => $label ) : ?>
				<label class="icisb-inline"><input type="checkbox" name="icisb[modes][]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $modes, true ) ); ?>> <?php echo esc_html( $label ); ?></label>
			<?php endforeach; ?>
		</fieldset>

		<p><label class="icisb-inline"><input type="checkbox" name="icisb[hrd]" value="1" <?php checked( $meta( 'hrd' ) ); ?>> <?php esc_html_e( 'HRD Corp claimable', 'icisb-core' ); ?></label></p>

		<p>
			<label for="icisb-duration"><?php esc_html_e( 'Duration', 'icisb-core' ); ?></label>
			<input type="text" id="icisb-duration" name="icisb[duration]" value="<?php echo esc_attr( $meta( 'duration' ) ); ?>">
		</p>
		<p>
			<label for="icisb-fee"><?php esc_html_e( 'Fee (MYR, optional)', 'icisb-core' ); ?></label>
			<input type="number" min="0" step="0.01" id="icisb-fee" name="icisb[fee_amount]" value="<?php echo esc_attr( $meta( 'fee_amount' ) ); ?>">
		</p>
		<p>
			<label for="icisb-fee-note"><?php esc_html_e( 'Fee note', 'icisb-core' ); ?></label>
			<input type="text" class="regular-text" id="icisb-fee-note" name="icisb[fee_note]" value="<?php echo esc_attr( $meta( 'fee_note' ) ); ?>">
		</p>

		<h4><?php esc_html_e( 'Sessions', 'icisb-core' ); ?></h4>
		<p class="description"><?php esc_html_e( 'All fields are optional. A session with no end date ends on its start date.', 'icisb-core' ); ?></p>
		<table class="widefat icisb-sessions">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Start date', 'icisb-core' ); ?></th>
					<th><?php esc_html_e( 'End date', 'icisb-core' ); ?></th>
					<th><?php esc_html_e( 'Venue', 'icisb-core' ); ?></th>
					<th><?php esc_html_e( 'Mode', 'icisb-core' ); ?></th>
					<th></th>
				</tr>
			</thead>
			<tbody>
				<?php
				// One empty row is always there to fill in.
				foreach ( array_merge( $sessions, array( array() ) ) as $index => $session ) {
					icisb_programme_session_row( $index, $session );
				}
				?>
			</tbody>
		</table>
		<template id="icisb-session-template"><?php icisb_programme_session_row( '__i__', array() ); ?></template>
		<p><button type="button" class="button" id="icisb-add-session"><?php esc_html_e( 'Add session', 'icisb-core' ); ?></button></p>

		<p>
			<label for="icisb-objectives"><?php esc_html_e( 'Objectives (one per line)', 'icisb-core' ); ?></label>
			<textarea class="large-text" rows="5" id="icisb-objectives" name="icisb[objectives]"><?php echo esc_textarea( $meta( 'objectives' ) ); ?></textarea>
		</p>

		<p><label class="icisb-inline"><input type="checkbox" name="icisb[reg_open]" value="1" <?php checked( $meta( 'reg_open' ) ); ?>> <?php esc_html_e( 'Registration open', 'icisb-core' ); ?></label></p>
		<p>
			<label for="icisb-reg-closes"><?php esc_html_e( 'Registration closes (optional)', 'icisb-core' ); ?></label>
			<input type="date" id="icisb-reg-closes" name="icisb[reg_closes]" value="<?php echo esc_attr( $meta( 'reg_closes' ) ); ?>">
		</p>
		<p><label class="icisb-inline"><input type="checkbox" name="icisb[featured]" value="1" <?php checked( $meta( 'featured' ) ); ?>> <?php esc_html_e( 'Featured on home', 'icisb-core' ); ?></label></p>

		<p>
			<span class="icisb-label"><?php esc_html_e( 'Brochure (PDF, optional)', 'icisb-core' ); ?></span>
			<input type="hidden" id="icisb-brochure-id" name="icisb[brochure_id]" value="<?php echo esc_attr( $brochure ); ?>">
			<span id="icisb-brochure-name"><?php echo esc_html( $brochure ? basename( (string) get_attached_file( $brochure ) ) : '' ); ?></span>
			<button type="button" class="button" id="icisb-brochure-choose"><?php esc_html_e( 'Choose file', 'icisb-core' ); ?></button>
			<button type="button" class="button-link" id="icisb-brochure-remove"><?php esc_html_e( 'Remove', 'icisb-core' ); ?></button>
		</p>
	</div>
	<?php
}

/**
 * A real date in Y-m-d, or an empty string.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function icisb_clean_date( $value ) {
	if ( ! is_string( $value ) || ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) ) {
		return '';
	}

	return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $value : '';
}

/**
 * Clean session rows, drop empty ones and sort by date.
 *
 * @param mixed $rows Raw rows.
 * @return array
 */
function icisb_clean_sessions( $rows ) {
	$clean = array();

	foreach ( is_array( $rows ) ? $rows : array() as $row ) {
		$start = icisb_clean_date( $row['start'] ?? '' );
		$end   = icisb_clean_date( $row['end'] ?? '' );
		$venue = sanitize_text_field( $row['venue'] ?? '' );
		$mode  = sanitize_key( $row['mode'] ?? '' );
		$mode  = isset( icisb_programme_modes()[ $mode ] ) ? $mode : '';

		if ( '' === $start . $end . $venue . $mode ) {
			continue;
		}

		$start = '' === $start ? $end : $start;
		$end   = $end < $start ? $start : $end;

		$clean[] = compact( 'start', 'end', 'venue', 'mode' );
	}

	// Undated sessions go last.
	usort(
		$clean,
		static function ( $a, $b ) {
			return strcmp( $a['start'] ? $a['start'] : '9999', $b['start'] ? $b['start'] : '9999' );
		}
	);

	return $clean;
}

/**
 * Save the box.
 *
 * @param int $post_id Programme ID.
 */
function icisb_programme_save( $post_id ) {
	if ( ! isset( $_POST['icisb_programme_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['icisb_programme_nonce'] ), 'icisb_programme_save' ) ) {
		return;
	}

	if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	// Each value is cleaned below.
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$in = isset( $_POST['icisb'] ) && is_array( $_POST['icisb'] ) ? wp_unslash( $_POST['icisb'] ) : array();

	foreach ( array( 'icisb_prog_cat', 'icisb_prog_type' ) as $taxonomy ) {
		$term = absint( $in[ $taxonomy ] ?? 0 );
		wp_set_object_terms( $post_id, $term && term_exists( $term, $taxonomy ) ? array( $term ) : array(), $taxonomy );
	}

	$fee      = str_replace( ',', '', sanitize_text_field( $in['fee_amount'] ?? '' ) );
	$brochure = absint( $in['brochure_id'] ?? 0 );

	$values = array(
		'modes'       => array_values( array_intersect( array_keys( icisb_programme_modes() ), (array) ( $in['modes'] ?? array() ) ) ),
		'hrd'         => empty( $in['hrd'] ) ? '' : '1',
		'duration'    => sanitize_text_field( $in['duration'] ?? '' ),
		'fee_amount'  => is_numeric( $fee ) && $fee >= 0 ? $fee : '',
		'fee_note'    => sanitize_text_field( $in['fee_note'] ?? '' ),
		'sessions'    => icisb_clean_sessions( $in['sessions'] ?? array() ),
		'objectives'  => sanitize_textarea_field( $in['objectives'] ?? '' ),
		'reg_open'    => empty( $in['reg_open'] ) ? '' : '1',
		'reg_closes'  => icisb_clean_date( $in['reg_closes'] ?? '' ),
		'featured'    => empty( $in['featured'] ) ? '' : '1',
		'brochure_id' => 'application/pdf' === get_post_mime_type( $brochure ) ? $brochure : 0,
	);

	foreach ( $values as $key => $value ) {
		// update_post_meta unslashes, so slash first.
		update_post_meta( $post_id, '_icisb_' . $key, wp_slash( $value ) );
	}
}
