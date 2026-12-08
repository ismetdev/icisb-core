<?php
/**
 * Move settings between sites as JSON, without copying the database.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_post_icisb_export_settings', 'icisb_export_settings' );
add_action( 'admin_post_icisb_import_settings', 'icisb_import_settings' );

/**
 * Settings in the export file. Approval is left out, and the page is named by slug.
 *
 * @return array
 */
function icisb_settings_export_data() {
	$settings = icisb_get_settings();
	$page     = $settings['privacy_policy_page'] ? get_post( $settings['privacy_policy_page'] ) : null;

	unset( $settings['privacy_approved'], $settings['privacy_policy_page'] );

	return array(
		'plugin'              => 'icisb-core',
		'format'              => 1,
		'privacy_policy_slug' => $page ? get_page_uri( $page ) : '',
		'settings'            => $settings,
		'redirects'           => array_values( (array) get_option( ICISB_REDIRECTS_OPTION, array() ) ),
	);
}

/**
 * Save settings from an export file.
 *
 * Import never turns approval on. It turns it off if the policy page changes.
 *
 * @param mixed $data Decoded JSON.
 * @return string Result code: done, nopage or invalid.
 */
function icisb_settings_import_data( $data ) {
	if ( ! is_array( $data ) || 'icisb-core' !== ( $data['plugin'] ?? '' ) || 1 !== ( $data['format'] ?? 0 ) || ! is_array( $data['settings'] ?? null ) ) {
		return 'invalid';
	}

	$current = icisb_get_settings();
	$values  = array_intersect_key( $data['settings'], icisb_default_settings() );

	unset( $values['privacy_approved'], $values['privacy_policy_page'] );

	$new    = array_merge( $current, $values );
	$result = 'done';
	$slug   = is_string( $data['privacy_policy_slug'] ?? null ) ? $data['privacy_policy_slug'] : '';

	if ( '' !== $slug ) {
		$page = get_page_by_path( $slug );

		if ( $page ) {
			$new['privacy_policy_page'] = $page->ID;
		} else {
			$result = 'nopage';
		}
	}

	if ( (int) $new['privacy_policy_page'] !== (int) $current['privacy_policy_page'] ) {
		$new['privacy_approved'] = false;
	}

	update_option( ICISB_SETTINGS_OPTION, icisb_sanitize_settings( $new ) );

	// A file without redirects leaves the current list alone.
	if ( is_array( $data['redirects'] ?? null ) ) {
		update_option( ICISB_REDIRECTS_OPTION, icisb_sanitize_redirects( $data['redirects'] ) );
	}

	return $result;
}

/**
 * Stop unless this user sent this form.
 *
 * @param string $action Nonce action.
 */
function icisb_check_settings_request( $action ) {
	if ( ! current_user_can( icisb_settings_capability() ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'icisb-core' ), '', array( 'response' => 403 ) );
	}

	check_admin_referer( $action );
}

/**
 * Download the settings file.
 */
function icisb_export_settings() {
	icisb_check_settings_request( 'icisb_export_settings' );

	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="icisb-settings-' . gmdate( 'Y-m-d' ) . '.json"' );

	echo wp_json_encode( icisb_settings_export_data(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	exit;
}

/**
 * Read the uploaded settings file.
 */
function icisb_import_settings() {
	icisb_check_settings_request( 'icisb_import_settings' );

	$result = 'invalid';
	// The path is only read after is_uploaded_file() confirms it.
	// The nonce is checked above, in icisb_check_settings_request().
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput, WordPress.Security.NonceVerification.Missing
	$path = isset( $_FILES['icisb_file']['tmp_name'] ) ? (string) $_FILES['icisb_file']['tmp_name'] : '';

	if ( $path && is_uploaded_file( $path ) && filesize( $path ) <= 100 * KB_IN_BYTES ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$result = icisb_settings_import_data( json_decode( file_get_contents( $path ), true ) );
	}

	wp_safe_redirect( admin_url( 'admin.php?page=icisb-settings&icisb_import=' . $result ) );
	exit;
}

/**
 * Export and import forms on the settings page.
 */
function icisb_export_import_section() {
	$messages = array(
		'done'    => array( 'success', __( 'Settings imported. Check them, then set privacy approval by hand if needed.', 'icisb-core' ) ),
		'nopage'  => array( 'warning', __( 'Settings imported, but the privacy policy page was not found. Choose it above.', 'icisb-core' ) ),
		'invalid' => array( 'error', __( 'Nothing imported. Choose an ICISB settings file.', 'icisb-core' ) ),
	);

	// Only picks one of the fixed messages above.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$result = isset( $_GET['icisb_import'] ) ? sanitize_key( $_GET['icisb_import'] ) : '';
	?>
	<hr>
	<h2><?php esc_html_e( 'Export and import', 'icisb-core' ); ?></h2>

	<?php if ( isset( $messages[ $result ] ) ) : ?>
		<div class="notice notice-<?php echo esc_attr( $messages[ $result ][0] ); ?> inline"><p><?php echo esc_html( $messages[ $result ][1] ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="icisb_export_settings">
		<?php wp_nonce_field( 'icisb_export_settings' ); ?>
		<?php submit_button( __( 'Download settings file', 'icisb-core' ), 'secondary', 'submit', false ); ?>
	</form>

	<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="icisb_import_settings">
		<?php wp_nonce_field( 'icisb_import_settings' ); ?>
		<p>
			<label for="icisb-file"><?php esc_html_e( 'Settings file', 'icisb-core' ); ?></label>
			<input type="file" id="icisb-file" name="icisb_file" accept=".json,application/json" required>
		</p>
		<p><?php esc_html_e( 'Import replaces the settings above and the redirect list. It never turns on privacy approval.', 'icisb-core' ); ?></p>
		<?php submit_button( __( 'Import settings', 'icisb-core' ), 'secondary', 'submit', false ); ?>
	</form>
	<?php
}
