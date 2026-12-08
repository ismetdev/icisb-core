<?php
/**
 * Redirects screen.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'icisb_redirects_menu', 11 );
add_action( 'admin_init', 'icisb_redirects_register' );
add_filter( 'option_page_capability_icisb_redirects', 'icisb_settings_capability' );

/**
 * Add the page under ICISB Settings.
 */
function icisb_redirects_menu() {
	add_submenu_page( 'icisb-settings', __( 'Redirects', 'icisb-core' ), __( 'Redirects', 'icisb-core' ), icisb_settings_capability(), 'icisb-redirects', 'icisb_redirects_page' );
}

/**
 * Register the option with its sanitiser.
 */
function icisb_redirects_register() {
	register_setting(
		'icisb_redirects',
		ICISB_REDIRECTS_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'icisb_sanitize_redirects',
		)
	);
}

/**
 * Print the page.
 */
function icisb_redirects_page() {
	if ( ! current_user_can( icisb_settings_capability() ) ) {
		return;
	}

	$rows = (array) get_option( ICISB_REDIRECTS_OPTION, array() );

	// Empty rows for new entries.
	for ( $i = 0; $i < 3; $i++ ) {
		$rows[] = array(
			'from'    => '',
			'to'      => '',
			'enabled' => true,
		);
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Redirects', 'icisb-core' ); ?></h1>
		<?php settings_errors(); ?>
		<p><?php esc_html_e( 'A redirect works only when the old address would show "not found". Unpublish the old page first. To remove a row, clear its old path.', 'icisb-core' ); ?></p>

		<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
			<?php settings_fields( 'icisb_redirects' ); ?>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Old path', 'icisb-core' ); ?></th>
						<th><?php esc_html_e( 'Target', 'icisb-core' ); ?></th>
						<th><?php esc_html_e( 'On', 'icisb-core' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( array_values( $rows ) as $index => $row ) : ?>
						<?php $name = ICISB_REDIRECTS_OPTION . '[' . $index . ']'; ?>
						<tr>
							<td><input type="text" class="widefat" name="<?php echo esc_attr( $name ); ?>[from]" value="<?php echo esc_attr( $row['from'] ); ?>" aria-label="<?php esc_attr_e( 'Old path', 'icisb-core' ); ?>"></td>
							<td><input type="text" class="widefat" name="<?php echo esc_attr( $name ); ?>[to]" value="<?php echo esc_attr( $row['to'] ); ?>" aria-label="<?php esc_attr_e( 'Target', 'icisb-core' ); ?>"></td>
							<td><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[enabled]" value="1" <?php checked( ! empty( $row['enabled'] ) ); ?> aria-label="<?php esc_attr_e( 'On', 'icisb-core' ); ?>"></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
