<?php
/**
 * ICISB Settings page, sanitising, launch notice and cache purge.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'icisb_settings_menu' );
add_action( 'admin_init', 'icisb_settings_register' );
add_action( 'admin_notices', 'icisb_privacy_notice' );
add_action( 'add_option_' . ICISB_SETTINGS_OPTION, 'icisb_purge_cache' );
add_action( 'update_option_' . ICISB_SETTINGS_OPTION, 'icisb_purge_cache' );

// Lets options.php save with the same capability as the page.
add_filter( 'option_page_capability_icisb_settings', 'icisb_settings_capability' );

/**
 * Capability for settings.
 *
 * @return string
 */
function icisb_settings_capability() {
	return 'icisb_manage_settings';
}

/**
 * Add the menu page.
 */
function icisb_settings_menu() {
	add_menu_page(
		__( 'ICISB Settings', 'icisb-core' ),
		__( 'ICISB Settings', 'icisb-core' ),
		icisb_settings_capability(),
		'icisb-settings',
		'icisb_settings_page',
		'dashicons-building',
		58
	);
}

/**
 * Register the option with its sanitiser.
 */
function icisb_settings_register() {
	register_setting(
		'icisb_settings',
		ICISB_SETTINGS_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'icisb_sanitize_settings',
		)
	);
}

/**
 * Show a message on the settings page, when WordPress can.
 *
 * @param string $message Message.
 */
function icisb_settings_warning( $message ) {
	if ( function_exists( 'add_settings_error' ) ) {
		add_settings_error( ICISB_SETTINGS_OPTION, 'icisb_' . md5( $message ), $message, 'warning' );
	}
}

/**
 * Clean every setting. Safe to run twice on the same data.
 *
 * @param mixed $input Raw values.
 * @return array
 */
function icisb_sanitize_settings( $input ) {
	$input    = is_array( $input ) ? $input : array();
	$old      = icisb_get_settings();
	$defaults = icisb_default_settings();
	$clean    = array();

	$text = static function ( $key ) use ( $input ) {
		return isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? trim( (string) $input[ $key ] ) : '';
	};

	foreach ( array( 'company_name', 'parent_name', 'phone_mobile', 'phone_office' ) as $key ) {
		$clean[ $key ] = sanitize_text_field( $text( $key ) );
	}

	foreach ( array( 'address', 'office_hours' ) as $key ) {
		$clean[ $key ] = sanitize_textarea_field( $text( $key ) );
	}

	foreach ( array( 'website', 'map_url' ) as $key ) {
		$clean[ $key ] = esc_url_raw( $text( $key ), array( 'http', 'https' ) );
	}

	// An invalid email keeps the old value. An empty routing email uses the default.
	foreach ( array( 'email_general', 'email_training', 'route_general', 'route_training' ) as $key ) {
		$value = $text( $key );

		if ( '' !== $value && ! is_email( $value ) ) {
			/* translators: %s: the text that was entered. */
			icisb_settings_warning( sprintf( __( '"%s" is not a valid email. The old value was kept.', 'icisb-core' ), sanitize_text_field( $value ) ) );
			$value = $old[ $key ];
		}

		$clean[ $key ] = '' === $value ? $defaults[ $key ] : sanitize_email( $value );
	}

	$socials          = isset( $input['socials'] ) && is_array( $input['socials'] ) ? $input['socials'] : array();
	$clean['socials'] = array();

	foreach ( array_keys( icisb_social_platforms() ) as $platform ) {
		$url = isset( $socials[ $platform ] ) && is_scalar( $socials[ $platform ] ) ? trim( (string) $socials[ $platform ] ) : '';

		$clean['socials'][ $platform ] = esc_url_raw( $url, array( 'http', 'https' ) );
	}

	foreach ( array( 'cta_consult_page', 'cta_corporate_page', 'done_page_register', 'done_page_corporate', 'done_page_general' ) as $key ) {
		$cta_page      = absint( $text( $key ) );
		$clean[ $key ] = $cta_page && 'page' === get_post_type( $cta_page ) ? $cta_page : 0;
	}

	$page = absint( $text( 'privacy_policy_page' ) );

	$clean['privacy_policy_page'] = $page && 'page' === get_post_type( $page ) ? $page : 0;

	$months = absint( $text( 'retention_months' ) );
	$limit  = absint( $text( 'rate_limit' ) );

	$clean['retention_months'] = $months ? $months : '';
	$clean['rate_limit']       = $limit ? $limit : $defaults['rate_limit'];
	$clean['ack_email']        = ! empty( $input['ack_email'] );

	// Only the superadmin changes approval, and only with a policy page set.
	$approved = current_user_can( icisb_settings_capability() ) ? ! empty( $input['privacy_approved'] ) : (bool) $old['privacy_approved'];

	if ( $approved && ! $clean['privacy_policy_page'] ) {
		icisb_settings_warning( __( 'Choose the privacy policy page before you mark it approved.', 'icisb-core' ) );
		$approved = false;
	}

	$clean['privacy_approved'] = $approved;

	return $clean;
}

/**
 * Notice on every admin screen until legal staff approve the policy.
 */
function icisb_privacy_notice() {
	if ( icisb_get_settings()['privacy_approved'] ) {
		return;
	}

	printf(
		'<div class="notice notice-error"><p><strong>%s</strong></p></div>',
		esc_html__( 'Launch blocked: privacy policy needs legal approval', 'icisb-core' )
	);
}

/**
 * Print one table row with a text input or textarea.
 *
 * @param string $key   Setting key, or socials.<platform>.
 * @param string $label Label.
 * @param string $value Current value.
 * @param string $type  Input type, or textarea.
 * @param string $help  Help text.
 */
function icisb_settings_row( $key, $label, $value, $type = 'text', $help = '' ) {
	$parts = explode( '.', $key );
	$name  = ICISB_SETTINGS_OPTION . '[' . implode( '][', $parts ) . ']';
	$id    = 'icisb-' . implode( '-', $parts );

	echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';

	if ( 'textarea' === $type ) {
		echo '<textarea class="large-text" rows="3" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea>';
	} else {
		echo '<input class="regular-text" type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
	}

	if ( $help ) {
		echo '<p class="description">' . esc_html( $help ) . '</p>';
	}

	echo '</td></tr>';
}

/**
 * Print the settings page.
 */
function icisb_settings_page() {
	if ( ! current_user_can( icisb_settings_capability() ) ) {
		return;
	}

	$s = icisb_get_settings();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'ICISB Settings', 'icisb-core' ); ?></h1>
		<?php settings_errors(); ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
			<?php settings_fields( 'icisb_settings' ); ?>

			<h2><?php esc_html_e( 'Site details', 'icisb-core' ); ?></h2>
			<p><?php esc_html_e( 'These show on the website.', 'icisb-core' ); ?></p>
			<table class="form-table" role="presentation">
				<?php
				icisb_settings_row( 'company_name', __( 'Company name', 'icisb-core' ), $s['company_name'] );
				icisb_settings_row( 'parent_name', __( 'Parent company', 'icisb-core' ), $s['parent_name'] );
				icisb_settings_row( 'email_general', __( 'General email', 'icisb-core' ), $s['email_general'], 'email' );
				icisb_settings_row( 'email_training', __( 'Training email', 'icisb-core' ), $s['email_training'], 'email' );
				icisb_settings_row( 'phone_mobile', __( 'Mobile phone', 'icisb-core' ), $s['phone_mobile'] );
				icisb_settings_row( 'phone_office', __( 'Office phone', 'icisb-core' ), $s['phone_office'] );
				icisb_settings_row( 'address', __( 'Address', 'icisb-core' ), $s['address'], 'textarea' );
				icisb_settings_row( 'office_hours', __( 'Office hours', 'icisb-core' ), $s['office_hours'], 'textarea' );
				icisb_settings_row( 'website', __( 'Website', 'icisb-core' ), $s['website'], 'url', __( 'Leave empty to use this site address.', 'icisb-core' ) );
				icisb_settings_row( 'map_url', __( 'Map link', 'icisb-core' ), $s['map_url'], 'url' );

				foreach ( icisb_social_platforms() as $platform => $label ) {
					icisb_settings_row( 'socials.' . $platform, $label, $s['socials'][ $platform ], 'url' );
				}
				?>
			</table>

			<h2><?php esc_html_e( 'Form email routing', 'icisb-core' ); ?></h2>
			<p><?php esc_html_e( 'Where form entries are sent. These do not show on the website.', 'icisb-core' ); ?></p>
			<table class="form-table" role="presentation">
				<?php
				icisb_settings_row( 'route_training', __( 'Register and Corporate Training forms', 'icisb-core' ), $s['route_training'], 'email' );
				icisb_settings_row( 'route_general', __( 'General enquiry form', 'icisb-core' ), $s['route_general'], 'email', __( 'An empty routing field sends to the site admin email.', 'icisb-core' ) );
				foreach ( icisb_forms() as $icisb_form_key => $icisb_form_label ) {
					$icisb_after_key = 'done_page_' . $icisb_form_key;
					?>
					<tr>
						<th scope="row"><label for="icisb-<?php echo esc_attr( $icisb_after_key ); ?>">
							<?php
							/* translators: %s: form name. */
							echo esc_html( sprintf( __( 'After sending: %s', 'icisb-core' ), $icisb_form_label ) );
							?>
						</label></th>
						<td>
							<?php
							wp_dropdown_pages(
								array(
									'name'              => esc_attr( 'icisb_settings[' . $icisb_after_key . ']' ),
									'id'                => esc_attr( 'icisb-' . $icisb_after_key ),
									'selected'          => (int) $s[ $icisb_after_key ],
									'show_option_none'  => esc_html__( 'Stay on the page and show a message', 'icisb-core' ),
									'option_none_value' => '0',
								)
							);
							?>
						</td>
					</tr>
					<?php
				}

				icisb_settings_row( 'rate_limit', __( 'Submissions allowed per hour', 'icisb-core' ), $s['rate_limit'], 'number', __( 'Counted for each visitor.', 'icisb-core' ) );
				?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Acknowledgement email', 'icisb-core' ); ?></th>
					<td><label><input type="checkbox" name="icisb_settings[ack_email]" value="1" <?php checked( $s['ack_email'] ); ?>> <?php esc_html_e( 'Email the visitor after they send a form', 'icisb-core' ); ?></label></td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Service Enquire buttons', 'icisb-core' ); ?></h2>
			<p><?php esc_html_e( 'The page an Enquire button opens. The page needs the matching form. If you choose none, the button opens the contact page.', 'icisb-core' ); ?></p>
			<table class="form-table" role="presentation">
				<?php
				$icisb_cta_fields = array(
					'cta_consult_page'   => __( 'Consultancy services (general enquiry form)', 'icisb-core' ),
					'cta_corporate_page' => __( 'Corporate Training (corporate enquiry form)', 'icisb-core' ),
				);

				foreach ( $icisb_cta_fields as $icisb_cta_key => $icisb_cta_label ) {
					?>
					<tr>
						<th scope="row"><label for="icisb-<?php echo esc_attr( $icisb_cta_key ); ?>"><?php echo esc_html( $icisb_cta_label ); ?></label></th>
						<td>
							<?php
							wp_dropdown_pages(
								array(
									'name'              => esc_attr( 'icisb_settings[' . $icisb_cta_key . ']' ),
									'id'                => esc_attr( 'icisb-' . $icisb_cta_key ),
									'selected'          => (int) $s[ $icisb_cta_key ],
									'show_option_none'  => esc_html__( 'Contact page', 'icisb-core' ),
									'option_none_value' => '0',
								)
							);
							?>
						</td>
					</tr>
					<?php
				}
				?>
			</table>

			<h2><?php esc_html_e( 'Privacy', 'icisb-core' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="icisb-privacy-page"><?php esc_html_e( 'Privacy policy page', 'icisb-core' ); ?></label></th>
					<td>
						<?php
						wp_dropdown_pages(
							array(
								'name'              => 'icisb_settings[privacy_policy_page]',
								'id'                => 'icisb-privacy-page',
								'selected'          => (int) $s['privacy_policy_page'],
								'show_option_none'  => esc_html__( 'None', 'icisb-core' ),
								'option_none_value' => '0',
							)
						);
						?>
						<p class="description"><?php esc_html_e( 'The page must be published for the website to link to it.', 'icisb-core' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Privacy policy approved', 'icisb-core' ); ?></th>
					<td><label><input type="checkbox" name="icisb_settings[privacy_approved]" value="1" <?php checked( $s['privacy_approved'] ); ?>> <?php esc_html_e( 'ICISB legal or compliance staff approved the text', 'icisb-core' ); ?></label></td>
				</tr>
				<?php icisb_settings_row( 'retention_months', __( 'Delete entries after (months)', 'icisb-core' ), $s['retention_months'], 'number', __( 'Leave empty to keep entries until staff delete them. A number here permanently deletes older entries once a day.', 'icisb-core' ) ); ?>
			</table>

			<?php submit_button(); ?>
		</form>

		<?php icisb_export_import_section(); ?>
	</div>
	<?php
}
