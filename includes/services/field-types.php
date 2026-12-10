<?php
/**
 * Field types of the service field engine: sanitise, read and print.
 *
 * Every value is cleaned by its type when it is saved, and escaped when it is
 * printed. A repeater is stored as one JSON text, so the data stays readable.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clean a money amount.
 *
 * @param mixed $raw Raw value.
 * @return string Two decimals, or empty.
 */
function icisb_service_clean_money( $raw ) {
	$text = str_ireplace( 'RM', '', (string) ( is_scalar( $raw ) ? $raw : '' ) );

	// A minus sign is a mistake here, so refuse it, do not turn -5 into 5.
	if ( str_contains( $text, '-' ) ) {
		return '';
	}

	$text = preg_replace( '/[^0-9.]/', '', $text );

	if ( '' === $text || ! is_numeric( $text ) || (float) $text > 99999999.99 ) {
		return '';
	}

	return number_format( (float) $text, 2, '.', '' );
}

/**
 * Clean a web address. A path on this site, such as /contact/, is allowed.
 *
 * @param mixed $raw Raw value.
 * @return string
 */
function icisb_service_clean_url( $raw ) {
	$url = trim( is_scalar( $raw ) ? (string) $raw : '' );

	if ( '' === $url ) {
		return '';
	}

	if ( str_starts_with( $url, '/' ) && ! str_starts_with( $url, '//' ) ) {
		return esc_url_raw( $url );
	}

	return esc_url_raw( $url, array( 'http', 'https' ) );
}

/**
 * Longest text a field keeps. The suggested length from the counter is a goal,
 * so the hard limit is twice that.
 *
 * @param array $field Normalised field.
 * @return int
 */
function icisb_service_max_length( array $field ) {
	if ( $field['counter'] > 0 ) {
		return $field['counter'] * 2;
	}

	return 'textarea' === $field['type'] ? 2000 : 300;
}

/**
 * Cut a text to a number of characters. mbstring is optional in PHP.
 *
 * @param string $text Text.
 * @param int    $max  Longest length.
 * @return string
 */
function icisb_service_cut( $text, $max ) {
	return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max ) : substr( $text, 0, $max );
}

/**
 * Clean one value by field type.
 *
 * @param array $field   Normalised field.
 * @param mixed $raw     Unslashed value from the form.
 * @param int   $post_id Service being saved. A service cannot relate to itself.
 * @return mixed A string, int, bool or list, by type. Empty means nothing to store.
 */
function icisb_service_sanitise_value( array $field, $raw, $post_id = 0 ) {
	switch ( $field['type'] ) {
		case 'text':
			return is_scalar( $raw ) ? icisb_service_cut( sanitize_text_field( (string) $raw ), icisb_service_max_length( $field ) ) : '';

		case 'textarea':
			return is_scalar( $raw ) ? icisb_service_cut( sanitize_textarea_field( (string) $raw ), icisb_service_max_length( $field ) ) : '';

		case 'richtext':
			return is_scalar( $raw ) ? wp_kses_post( (string) $raw ) : '';

		case 'number':
			$text = is_scalar( $raw ) ? str_replace( ',', '', trim( (string) $raw ) ) : '';

			return is_numeric( $text ) && abs( (float) $text ) <= 1000000000 ? (string) ( 0 + $text ) : '';

		case 'money':
			return icisb_service_clean_money( $raw );

		case 'url':
			return icisb_service_clean_url( $raw );

		case 'image':
			$id = is_scalar( $raw ) ? absint( $raw ) : 0;

			return $id && wp_attachment_is_image( $id ) ? $id : 0;

		case 'checkbox':
			return empty( $raw ) ? false : true;

		case 'select':
			$value = is_scalar( $raw ) ? (string) $raw : '';

			return in_array( $value, array_map( 'strval', array_keys( $field['options'] ) ), true ) ? $value : '';

		case 'multiselect':
			$allowed = array_map( 'strval', array_keys( $field['options'] ) );

			// Keep the order of the options.
			return array_values( array_intersect( $allowed, array_map( 'strval', array_filter( (array) $raw, 'is_scalar' ) ) ) );

		case 'repeater':
			$rows = array();

			foreach ( is_array( $raw ) ? $raw : array() as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}

				$clean = array();

				foreach ( $field['fields'] as $sub ) {
					$clean[ $sub['name'] ] = icisb_service_sanitise_value( $sub, $row[ $sub['name'] ] ?? '' );
				}

				// A row with nothing in it is dropped.
				if ( '' !== implode( '', $clean ) ) {
					$rows[] = $clean;
				}
			}

			return array_slice( $rows, 0, $field['max_rows'] );

		case 'post_picker':
			$ids = array();

			foreach ( (array) $raw as $id ) {
				$id = is_scalar( $id ) ? absint( $id ) : 0;

				if ( $id && (int) $post_id !== $id && in_array( get_post_type( $id ), icisb_service_post_types(), true ) ) {
					$ids[ $id ] = $id;
				}
			}

			return array_slice( array_values( $ids ), 0, $field['max_items'] );
	}

	return '';
}

/**
 * Whether a cleaned value holds nothing.
 *
 * @param mixed $value Cleaned value.
 * @return bool
 */
function icisb_service_value_is_empty( $value ) {
	return false === $value || 0 === $value || '' === $value || array() === $value;
}

/**
 * Read the stored value of a field.
 *
 * @param int   $post_id Service ID.
 * @param array $field   Normalised field.
 * @return mixed By type: string, int, bool or list. Never null.
 */
function icisb_service_get_value( $post_id, array $field ) {
	if ( 'excerpt' === $field['storage'] ) {
		return (string) get_post_field( 'post_excerpt', $post_id );
	}

	if ( 'content' === $field['storage'] ) {
		return (string) get_post_field( 'post_content', $post_id );
	}

	$stored = get_post_meta( $post_id, icisb_service_meta_key( $field['name'] ), true );

	switch ( $field['type'] ) {
		case 'image':
			return absint( $stored );

		case 'checkbox':
			return ! empty( $stored );

		case 'multiselect':
			return array_values( array_filter( (array) $stored, 'is_scalar' ) );

		case 'post_picker':
			return array_values( array_filter( array_map( 'absint', (array) $stored ) ) );

		case 'repeater':
			$rows = is_string( $stored ) ? json_decode( $stored, true ) : array();
			$out  = array();

			foreach ( is_array( $rows ) ? $rows : array() as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}

				$clean = array();

				foreach ( $field['fields'] as $sub ) {
					$clean[ $sub['name'] ] = isset( $row[ $sub['name'] ] ) && is_scalar( $row[ $sub['name'] ] ) ? (string) $row[ $sub['name'] ] : '';
				}

				$out[] = $clean;
			}

			return $out;
	}

	return is_scalar( $stored ) ? (string) $stored : '';
}

/**
 * Read every field of a service.
 *
 * @param int $post_id Service ID.
 * @return array Field name => value.
 */
function icisb_service_get_values( $post_id ) {
	$values = array();

	foreach ( icisb_service_fields( (string) get_post_type( $post_id ) ) as $name => $field ) {
		$values[ $name ] = icisb_service_get_value( $post_id, $field );
	}

	return $values;
}

/**
 * Store one cleaned value. An empty value removes the meta row.
 *
 * @param int   $post_id Service ID.
 * @param array $field   Normalised field.
 * @param mixed $value   Cleaned value.
 */
function icisb_service_store_value( $post_id, array $field, $value ) {
	$key = icisb_service_meta_key( $field['name'] );

	if ( icisb_service_value_is_empty( $value ) ) {
		delete_post_meta( $post_id, $key );
		return;
	}

	if ( 'repeater' === $field['type'] ) {
		$value = wp_json_encode( $value );
	} elseif ( true === $value ) {
		$value = '1';
	}

	// update_post_meta unslashes, so slash first.
	update_post_meta( $post_id, $key, wp_slash( $value ) );
}

/**
 * Print a character counter for a field.
 *
 * @param string $id     Input ID.
 * @param int    $target Suggested length.
 */
function icisb_service_counter( $id, $target ) {
	if ( $target > 0 ) {
		/* translators: 1: number of characters, 2: suggested length. */
		$text = __( '%1$s of %2$s characters', 'icisb-core' );
		?>
		<span class="icisb-counter" data-icisb-counter="<?php echo esc_attr( $id ); ?>" data-target="<?php echo esc_attr( $target ); ?>" data-template="<?php echo esc_attr( $text ); ?>" aria-live="polite"></span>
		<?php
	}
}

/**
 * Print the input of a text or textarea sub field in a repeater row.
 *
 * @param array  $sub   Sub field.
 * @param string $name  Input name.
 * @param string $value Value.
 * @param string $id    Input ID.
 */
function icisb_service_render_sub_input( array $sub, $name, $value, $id ) {
	?>
	<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $sub['label'] ); ?></label>
	<?php if ( 'textarea' === $sub['type'] ) : ?>
		<textarea class="widefat" rows="3" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
	<?php else : ?>
		<input type="text" class="widefat" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
	<?php endif; ?>
	<?php
	icisb_service_counter( $id, $sub['counter'] );
}

/**
 * Print one repeater row.
 *
 * @param array      $field Repeater field.
 * @param int|string $index Row number, or a placeholder for the script.
 * @param array      $row   Row values.
 */
function icisb_service_render_row( array $field, $index, array $row ) {
	?>
	<div class="icisb-row">
		<?php foreach ( $field['fields'] as $sub ) : ?>
			<p>
				<?php
				icisb_service_render_sub_input(
					$sub,
					'icisb_svc[' . $field['name'] . '][' . $index . '][' . $sub['name'] . ']',
					isset( $row[ $sub['name'] ] ) ? (string) $row[ $sub['name'] ] : '',
					'icisb_svc_' . $field['name'] . '_' . $index . '_' . $sub['name']
				);
				?>
			</p>
		<?php endforeach; ?>
		<p class="icisb-row-actions">
			<button type="button" class="button-link icisb-row-up"><?php esc_html_e( 'Move up', 'icisb-core' ); ?></button>
			<button type="button" class="button-link icisb-row-down"><?php esc_html_e( 'Move down', 'icisb-core' ); ?></button>
			<button type="button" class="button-link icisb-row-remove"><?php esc_html_e( 'Remove', 'icisb-core' ); ?></button>
		</p>
	</div>
	<?php
}

/**
 * Print the services a post picker can offer.
 *
 * @param array $field   Post picker field.
 * @param array $value   Chosen IDs.
 * @param int   $post_id Service being edited.
 */
function icisb_service_render_picker( array $field, array $value, $post_id ) {
	$choices = get_posts(
		array(
			'post_type'      => icisb_service_post_types(),
			'post_status'    => 'publish',
			'posts_per_page' => 200, // phpcs:ignore WordPress.WP.PostsPerPage
			'orderby'        => 'title',
			'order'          => 'ASC',
			'post__not_in'   => array( (int) $post_id ),
		)
	);

	for ( $i = 0; $i < $field['max_items']; $i++ ) {
		$id = 'icisb_svc_' . $field['name'] . '_' . $i;
		?>
		<p>
			<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>">
				<?php
				/* translators: %d: position in the list. */
				echo esc_html( sprintf( __( 'Related service %d', 'icisb-core' ), $i + 1 ) );
				?>
			</label>
			<select id="<?php echo esc_attr( $id ); ?>" name="icisb_svc[<?php echo esc_attr( $field['name'] ); ?>][]">
				<option value=""></option>
				<?php foreach ( $choices as $choice ) : ?>
					<option value="<?php echo esc_attr( $choice->ID ); ?>" <?php selected( isset( $value[ $i ] ) ? (int) $value[ $i ] : 0, $choice->ID ); ?>><?php echo esc_html( icisb_plain_text( $choice->post_title ) ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<?php
	}
}

/**
 * Print one field with its label and hint.
 *
 * @param array   $field Normalised field.
 * @param mixed   $value Stored value.
 * @param WP_Post $post  Service being edited.
 */
function icisb_service_render_field( array $field, $value, $post ) {
	$name  = $field['name'];
	$id    = 'icisb_svc_' . $name;
	$input = 'icisb_svc[' . $name . ']';

	// The core excerpt and content use their own names, and the core saves them.
	if ( 'excerpt' === $field['storage'] ) {
		$input = 'excerpt';
	} elseif ( 'content' === $field['storage'] ) {
		$input = 'content';
	}

	$required = $field['required'] ? ' <span class="icisb-required" aria-hidden="true">*</span><span class="screen-reader-text">' . esc_html__( '(required)', 'icisb-core' ) . '</span>' : '';
	$label    = esc_html( $field['label'] ) . $required;
	$allowed  = array(
		'span' => array(
			'class'       => true,
			'aria-hidden' => true,
		),
	);
	?>
	<div class="icisb-field icisb-field--<?php echo esc_attr( $field['type'] ); ?>">
		<?php if ( 'checkbox' === $field['type'] ) : ?>
			<p>
				<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $input ); ?>" value="1" <?php checked( (bool) $value ); ?>>
				<label class="icisb-inline" for="<?php echo esc_attr( $id ); ?>"><?php echo wp_kses( $label, $allowed ); ?></label>
			</p>
		<?php else : ?>
			<?php
			$label_tag = in_array( $field['type'], array( 'multiselect', 'repeater', 'post_picker', 'image' ), true ) ? 'span' : 'label';
			$for       = 'label' === $label_tag ? ' for="' . esc_attr( $id ) . '"' : '';
			?>
			<<?php echo esc_attr( $label_tag ); ?> class="icisb-label"<?php echo $for; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>><?php echo wp_kses( $label, $allowed ); ?></<?php echo esc_attr( $label_tag ); ?>>
			<?php
			switch ( $field['type'] ) {
				case 'text':
				case 'url':
				case 'number':
				case 'money':
					$html_type = 'url' === $field['type'] ? 'url' : 'text';
					$mode      = 'number' === $field['type'] || 'money' === $field['type'] ? 'decimal' : 'text';
					?>
					<input type="<?php echo esc_attr( $html_type ); ?>" inputmode="<?php echo esc_attr( $mode ); ?>" class="widefat" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $input ); ?>" value="<?php echo esc_attr( (string) $value ); ?>" placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>" maxlength="<?php echo esc_attr( icisb_service_max_length( $field ) ); ?>">
					<?php
					break;

				case 'textarea':
					?>
					<textarea class="widefat" rows="3" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $input ); ?>" maxlength="<?php echo esc_attr( icisb_service_max_length( $field ) ); ?>"><?php echo esc_textarea( (string) $value ); ?></textarea>
					<?php
					break;

				case 'richtext':
					wp_editor(
						(string) $value,
						$id,
						array(
							'textarea_name' => $input,
							'textarea_rows' => 8,
							'media_buttons' => false,
							'teeny'         => true,
						)
					);
					break;

				case 'image':
					icisb_media_field( $input, (int) $value, 'image', $field['label'] );
					break;

				case 'select':
					?>
					<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $input ); ?>">
						<option value=""></option>
						<?php foreach ( $field['options'] as $key => $text ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( (string) $value, (string) $key ); ?>><?php echo esc_html( $text ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php
					break;

				case 'multiselect':
					?>
					<span class="icisb-choices">
						<?php foreach ( $field['options'] as $key => $text ) : ?>
							<label class="icisb-inline">
								<input type="checkbox" name="<?php echo esc_attr( $input ); ?>[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( (string) $key, array_map( 'strval', (array) $value ), true ) ); ?>>
								<?php echo esc_html( $text ); ?>
							</label>
						<?php endforeach; ?>
					</span>
					<?php
					break;

				case 'repeater':
					?>
					<div class="icisb-repeater" data-next="<?php echo esc_attr( count( (array) $value ) ); ?>" data-max="<?php echo esc_attr( $field['max_rows'] ); ?>">
						<div class="icisb-rows">
							<?php
							foreach ( array_values( (array) $value ) as $index => $row ) {
								icisb_service_render_row( $field, $index, $row );
							}
							?>
						</div>
						<template class="icisb-row-template">
							<?php icisb_service_render_row( $field, '__i__', array() ); ?>
						</template>
						<button type="button" class="button icisb-row-add"><?php esc_html_e( 'Add a row', 'icisb-core' ); ?></button>
					</div>
					<?php
					break;

				case 'post_picker':
					icisb_service_render_picker( $field, (array) $value, $post->ID );
					break;
			}

			icisb_service_counter( $id, $field['counter'] );
			?>
		<?php endif; ?>
		<?php if ( '' !== $field['hint'] ) : ?>
			<p class="description"><?php echo esc_html( $field['hint'] ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}
