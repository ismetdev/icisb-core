<?php
/**
 * One form field.
 *
 * Args: field (schema), id, value, error.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$icisb_field = $args['field'];
$icisb_type  = $icisb_field['type'];
$icisb_id    = $args['id'];
$icisb_help  = $icisb_field['help'] ? $icisb_id . '-help' : '';
$icisb_full  = in_array( $icisb_type, array( 'textarea', 'checkbox' ), true ) || in_array( $icisb_field['name'], array( 'enquiry_type', 'programme' ), true );

$icisb_attributes = array(
	'id'               => $icisb_id,
	'name'             => $icisb_field['name'],
	'autocomplete'     => $icisb_field['autocomplete'],
	'aria-describedby' => trim( $icisb_help . ' ' . ( $args['error'] ? $icisb_id . '-error' : '' ) ),
	'aria-invalid'     => $args['error'] ? 'true' : '',
);

$icisb_html = '';

foreach ( array_filter( $icisb_attributes ) as $icisb_key => $icisb_value ) {
	$icisb_html .= ' ' . $icisb_key . '="' . esc_attr( $icisb_value ) . '"';
}

$icisb_html .= $icisb_field['required'] ? ' required' : '';
?>
<div class="icisb-field<?php echo $icisb_full ? ' icisb-field--full' : ''; ?><?php echo 'checkbox' === $icisb_type ? ' icisb-field--checkbox' : ''; ?>">
	<?php if ( 'checkbox' === $icisb_type ) : ?>
		<label>
			<input type="checkbox" value="1"<?php echo $icisb_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?> <?php checked( $args['value'], '1' ); ?>>
			<span><?php echo wp_kses_post( icisb_form_field_label( $icisb_field ) ); ?></span>
		</label>
	<?php else : ?>
		<label class="icisb-field__label" for="<?php echo esc_attr( $icisb_id ); ?>"><?php echo wp_kses_post( icisb_form_field_label( $icisb_field ) ); ?></label>
		<?php if ( 'select' === $icisb_type ) : ?>
			<select class="icisb-field__control"<?php echo $icisb_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
				<?php if ( 'programme' === $icisb_field['name'] ) : ?>
					<option value=""><?php esc_html_e( 'Choose a programme', 'icisb-core' ); ?></option>
				<?php endif; ?>
				<?php foreach ( $icisb_field['options'] as $icisb_option => $icisb_text ) : ?>
					<option value="<?php echo esc_attr( $icisb_option ); ?>" <?php selected( $args['value'], (string) $icisb_option ); ?>><?php echo esc_html( $icisb_text ); ?></option>
				<?php endforeach; ?>
			</select>
		<?php elseif ( 'textarea' === $icisb_type ) : ?>
			<textarea class="icisb-field__control" maxlength="5000"<?php echo $icisb_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>><?php echo esc_textarea( $args['value'] ); ?></textarea>
		<?php else : ?>
			<?php if ( 'text' === $icisb_type && $icisb_field['options'] ) : ?>
				<datalist id="<?php echo esc_attr( $icisb_id ); ?>-list">
					<?php foreach ( $icisb_field['options'] as $icisb_option ) : ?>
						<option value="<?php echo esc_attr( $icisb_option ); ?>"></option>
					<?php endforeach; ?>
				</datalist>
			<?php endif; ?>
			<input class="icisb-field__control" type="<?php echo esc_attr( $icisb_type ); ?>"<?php echo 'text' === $icisb_type && $icisb_field['options'] ? ' list="' . esc_attr( $icisb_id ) . '-list"' : ''; ?> value="<?php echo esc_attr( $args['value'] ); ?>"<?php echo 'number' === $icisb_type ? ' min="1" max="10000"' : ' maxlength="200"'; ?><?php echo $icisb_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
		<?php endif; ?>
	<?php endif; ?>
	<?php if ( $icisb_help ) : ?>
		<span class="icisb-field__help" id="<?php echo esc_attr( $icisb_help ); ?>"><?php echo esc_html( $icisb_field['help'] ); ?></span>
	<?php endif; ?>
	<?php if ( $args['error'] ) : ?>
		<span class="icisb-field__error" id="<?php echo esc_attr( $icisb_id ); ?>-error"><?php echo esc_html( $args['error'] ); ?></span>
	<?php endif; ?>
</div>
