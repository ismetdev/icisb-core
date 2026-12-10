<?php
/**
 * Shortcodes for Elementor and other pages.
 *
 * Only the tags are registered here. Each module loads when its shortcode runs,
 * so pages without a shortcode pay nothing. Output comes from template files, see
 * includes/templates/loader.php. Shortcodes print nothing that differs per
 * visitor, so cached pages stay safe.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'icisb_register_shortcodes' );

/**
 * Register the shortcode tags.
 */
function icisb_register_shortcodes() {
	$tags = array(
		'icisb_programmes'  => 'icisb_shortcode_programmes',
		'icisb_news'        => 'icisb_shortcode_news',
		'icisb_calendar'    => 'icisb_shortcode_calendar',
		'icisb_form'        => 'icisb_shortcode_form',
		'icisb_site_detail' => 'icisb_shortcode_site_detail',
		'icisb_socials'     => 'icisb_shortcode_socials',
		'icisb_services'    => 'icisb_shortcode_services',
	);

	foreach ( $tags as $tag => $callback ) {
		add_shortcode( $tag, $callback );
	}
}

/**
 * [icisb_programmes] Programme cards with filters.
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function icisb_shortcode_programmes( $atts ) {
	require_once ICISB_CORE_DIR . 'includes/shortcodes/programmes.php';

	return icisb_render_programmes( $atts );
}

/**
 * [icisb_news] Latest posts.
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function icisb_shortcode_news( $atts ) {
	require_once ICISB_CORE_DIR . 'includes/shortcodes/news.php';

	return icisb_render_news( $atts );
}

/**
 * [icisb_calendar] Month calendar.
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function icisb_shortcode_calendar( $atts ) {
	require_once ICISB_CORE_DIR . 'includes/shortcodes/calendar.php';

	return icisb_render_calendar( $atts );
}

/**
 * [icisb_form] One of the three forms.
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function icisb_shortcode_form( $atts ) {
	require_once ICISB_CORE_DIR . 'includes/shortcodes/forms.php';

	return icisb_render_form( $atts );
}

/**
 * [icisb_site_detail] One contact detail.
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function icisb_shortcode_site_detail( $atts ) {
	require_once ICISB_CORE_DIR . 'includes/shortcodes/site.php';

	return icisb_render_site_detail( $atts );
}

/**
 * [icisb_services] Service cards.
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function icisb_shortcode_services( $atts ) {
	require_once ICISB_CORE_DIR . 'includes/shortcodes/services.php';

	return icisb_render_services( $atts );
}

/**
 * [icisb_socials] Social links.
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function icisb_shortcode_socials( $atts ) {
	require_once ICISB_CORE_DIR . 'includes/shortcodes/site.php';

	return icisb_render_socials( $atts );
}
