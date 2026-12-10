<?php
/**
 * File picker shared by the edit boxes, and its admin assets.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_enqueue_scripts', 'icisb_edit_screen_assets' );

/**
 * Scripts and styles for our edit screens only.
 *
 * @param string $hook Admin page.
 */
function icisb_edit_screen_assets( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! in_array( get_current_screen()->post_type, array( 'icisb_programme', 'icisb_partner', 'icisb_consultancy', 'icisb_corporate', 'icisb_person' ), true ) ) {
		return;
	}

	wp_enqueue_media();
	wp_enqueue_style( 'icisb-admin', plugins_url( 'assets/css/admin.css', ICISB_CORE_FILE ), array(), filemtime( ICISB_CORE_DIR . 'assets/css/admin.css' ) );
	wp_enqueue_script( 'icisb-admin', plugins_url( 'assets/js/admin.js', ICISB_CORE_FILE ), array(), filemtime( ICISB_CORE_DIR . 'assets/js/admin.js' ), true );
}

/**
 * Print a field that picks one file from the media library.
 *
 * @param string $name  Input name.
 * @param int    $value Attachment ID, or 0.
 * @param string $mime  Allowed type, such as image or application/pdf.
 * @param string $label Label.
 */
function icisb_media_field( $name, $value, $mime, $label ) {
	?>
	<p class="icisb-media" data-type="<?php echo esc_attr( $mime ); ?>" data-title="<?php echo esc_attr( $label ); ?>">
		<span class="icisb-label"><?php echo esc_html( $label ); ?></span>
		<input type="hidden" class="icisb-media-id" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
		<span class="icisb-media-name"><?php echo esc_html( $value ? basename( (string) get_attached_file( $value ) ) : '' ); ?></span>
		<button type="button" class="button icisb-media-choose"><?php esc_html_e( 'Choose file', 'icisb-core' ); ?></button>
		<button type="button" class="button-link icisb-media-remove"><?php esc_html_e( 'Remove', 'icisb-core' ); ?></button>
	</p>
	<?php
}
