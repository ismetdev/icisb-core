<?php
/**
 * Yoast analysis bridge: sends the service text to the Yoast content analysis.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_enqueue_scripts', 'icisb_service_yoast_assets', 20 );

/**
 * Field names whose text Yoast should analyse.
 *
 * @return string[]
 */
function icisb_service_analysis_fields() {
	$names = array( 'overview', 'benefits', 'audience', 'deliverables', 'faq', 'extra_content' );

	/**
	 * Service fields whose text is added to the Yoast content analysis.
	 *
	 * @param string[] $names Field names.
	 */
	return array_values( array_filter( array_map( 'sanitize_key', (array) apply_filters( 'icisb_service_analysis_fields', $names ) ) ) );
}

/**
 * Load the bridge on a service edit screen when Yoast is active.
 *
 * @param string $hook Admin page.
 */
function icisb_service_yoast_assets( $hook ) {
	if ( ! defined( 'WPSEO_VERSION' ) || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}

	$screen = get_current_screen();

	if ( ! $screen || ! in_array( $screen->post_type, icisb_service_post_types(), true ) ) {
		return;
	}

	wp_enqueue_script( 'icisb-yoast-bridge', plugins_url( 'assets/js/yoast-bridge.js', ICISB_CORE_FILE ), array(), filemtime( ICISB_CORE_DIR . 'assets/js/yoast-bridge.js' ), true );
	wp_add_inline_script( 'icisb-yoast-bridge', 'window.icisbYoastBridge = ' . wp_json_encode( array( 'fields' => icisb_service_analysis_fields() ) ) . ';', 'before' );
}
