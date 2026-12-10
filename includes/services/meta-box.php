<?php
/**
 * Details box, admin assets and notices for the service post types.
 *
 * The box is built only from the field registry, so a new registry entry shows
 * here with no other change.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/fields.php';
require_once __DIR__ . '/field-types.php';

foreach ( icisb_service_post_types() as $icisb_service_type ) {
	add_action( 'add_meta_boxes_' . $icisb_service_type, 'icisb_service_add_meta_box' );
}

unset( $icisb_service_type );

add_action( 'admin_enqueue_scripts', 'icisb_service_assets' );
add_action( 'admin_notices', 'icisb_service_notices' );

/**
 * Add the box.
 *
 * @param WP_Post $post Service.
 */
function icisb_service_add_meta_box( $post ) {
	$title = 'icisb_corporate' === $post->post_type ? __( 'Training offer details', 'icisb-core' ) : __( 'Service details', 'icisb-core' );

	add_meta_box( 'icisb-service', $title, 'icisb_service_meta_box', $post->post_type, 'normal', 'high' );
}

/**
 * Print the box.
 *
 * @param WP_Post $post Service.
 */
function icisb_service_meta_box( $post ) {
	wp_nonce_field( 'icisb_service_save', 'icisb_service_nonce' );

	$group = '';
	?>
	<div class="icisb-box icisb-service-box">
		<?php
		foreach ( icisb_service_fields( $post->post_type ) as $field ) {
			if ( $field['group'] !== $group && '' !== $field['group'] ) {
				echo '<h3 class="icisb-group">' . esc_html( $field['group'] ) . '</h3>';
			}

			$group = $field['group'];

			icisb_service_render_field( $field, icisb_service_get_value( $post->ID, $field ), $post );
		}
		?>
	</div>
	<?php
}

/**
 * Scripts and styles for the service edit screens.
 *
 * @param string $hook Admin page.
 */
function icisb_service_assets( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! in_array( get_current_screen()->post_type, icisb_service_post_types(), true ) ) {
		return;
	}

	wp_enqueue_style( 'icisb-admin-services', plugins_url( 'assets/css/admin-services.css', ICISB_CORE_FILE ), array(), filemtime( ICISB_CORE_DIR . 'assets/css/admin-services.css' ) );
	wp_enqueue_script( 'icisb-admin-services', plugins_url( 'assets/js/admin-services.js', ICISB_CORE_FILE ), array(), filemtime( ICISB_CORE_DIR . 'assets/js/admin-services.js' ), true );
}

/**
 * Notices after saving: what stopped publishing, and a price warning.
 */
function icisb_service_notices() {
	$screen = get_current_screen();

	if ( ! $screen || 'post' !== $screen->base || ! in_array( $screen->post_type, icisb_service_post_types(), true ) ) {
		return;
	}

	$key     = 'icisb_svc_missing_' . get_current_user_id();
	$missing = get_transient( $key );

	if ( is_array( $missing ) && $missing ) {
		delete_transient( $key );
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: %s: list of field names. */
					__( 'Not published. Please fill in: %s.', 'icisb-core' ),
					implode( ', ', $missing )
				)
			)
		);
	}

	$post   = get_post();
	$fields = icisb_service_fields( $screen->post_type );

	// A warning only. It never stops saving or publishing.
	if ( $post && 'auto-draft' !== $post->post_status && isset( $fields['price_amount'], $fields['price_quote'] )
		&& icisb_service_value_is_empty( icisb_service_get_value( $post->ID, $fields['price_amount'] ) )
		&& icisb_service_value_is_empty( icisb_service_get_value( $post->ID, $fields['price_quote'] ) ) ) {
		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			esc_html__( 'No price is set and Contact us for quotation is not ticked. Visitors will see no price and no quote button.', 'icisb-core' )
		);
	}
}
