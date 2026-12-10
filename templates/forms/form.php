<?php
/**
 * One form.
 *
 * Args: form, fields (schema), action, result (status, message, errors, old), submit.
 *
 * It works as a normal post. A script in the theme can send it without a reload.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$icisb_result = $args['result'];
$icisb_status = $icisb_result['status'];
?>
<form class="icisb-form" id="<?php echo esc_attr( $args['form'] ); ?>-form" method="post"
	action="<?php echo esc_url( $args['action'] ); ?>"
	data-icisb-form="<?php echo esc_attr( $args['form'] ); ?>"
	data-rest="<?php echo esc_url( rest_url( 'icisb/v1/forms/' ) ); ?>"
	data-failed="<?php esc_attr_e( 'Your message was not sent. Please try again.', 'icisb-core' ); ?>">

	<div class="icisb-result<?php echo 'error' === $icisb_status ? ' icisb-result--error' : ''; ?>" data-icisb-result tabindex="-1" role="<?php echo 'error' === $icisb_status ? 'alert' : 'status'; ?>"<?php echo 'none' === $icisb_status ? ' hidden' : ''; ?>>
		<p><?php echo esc_html( $icisb_result['message'] ); ?></p>
	</div>

	<?php
	// Hidden inputs from the plugin, escaped there.
	echo icisb_form_hidden_fields( $args['form'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

	foreach ( $args['fields'] as $icisb_field ) {
		$icisb_name = $icisb_field['name'];

		echo icisb_get_template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the template.
			'forms/field.php',
			array(
				'field' => $icisb_field,
				'id'    => 'icisb-' . $args['form'] . '-' . $icisb_name,
				'value' => isset( $icisb_result['old'][ $icisb_name ] ) ? (string) $icisb_result['old'][ $icisb_name ] : '',
				'error' => isset( $icisb_result['errors'][ $icisb_name ] ) ? (string) $icisb_result['errors'][ $icisb_name ] : '',
			)
		);
	}
	?>
	<div>
		<p class="icisb-caption"><?php esc_html_e( '* Required', 'icisb-core' ); ?></p>
		<button type="submit" class="icisb-btn icisb-btn--gold"><?php echo esc_html( $args['submit'] ); ?></button>
	</div>
</form>
