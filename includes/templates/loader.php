<?php
/**
 * Template loader for shortcode output.
 *
 * The plugin ships plain default templates in templates/. The theme can replace
 * any of them with a file of the same name in its icisb-core/ folder. The child
 * theme wins over the parent theme, and both win over the plugin.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Template files that exist. Names outside this list are never loaded.
 *
 * @return string[]
 */
function icisb_template_names() {
	return array(
		'programmes/list.php',
		'programmes/card.php',
		'programmes/filters.php',
		'news/list.php',
		'news/card.php',
		'events/calendar.php',
		'forms/form.php',
		'forms/field.php',
		'site/socials.php',
		'services/list.php',
		'services/card.php',
	);
}

/**
 * Folder in the theme that holds overrides, with a trailing slash.
 *
 * @return string
 */
function icisb_template_folder() {
	$folder = (string) apply_filters( 'icisb_template_path', 'icisb-core/' );
	$folder = trim( preg_replace( '/[^A-Za-z0-9_\-\/]/', '', $folder ), '/' );

	return '' === $folder ? 'icisb-core/' : $folder . '/';
}

/**
 * Path of the file to use for a template name.
 *
 * @param string $name Name from icisb_template_names(), for example programmes/card.php.
 * @return string Empty for an unknown name.
 */
function icisb_locate_template( $name ) {
	if ( ! in_array( $name, icisb_template_names(), true ) ) {
		return '';
	}

	// Child theme first, then the parent theme, then the plugin.
	foreach ( array_unique( array( get_stylesheet_directory(), get_template_directory() ) ) as $directory ) {
		$file = trailingslashit( $directory ) . icisb_template_folder() . $name;

		if ( is_readable( $file ) ) {
			return $file;
		}
	}

	return ICISB_CORE_DIR . 'templates/' . $name;
}

/**
 * Run a template and return its output.
 *
 * @param string $name Template name.
 * @param array  $args Values for the template, read as $args.
 * @return string Empty for an unknown or missing file.
 */
function icisb_get_template( $name, array $args = array() ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- the included file reads $args.
	$file = icisb_locate_template( $name );

	if ( '' === $file || ! is_readable( $file ) ) {
		return '';
	}

	ob_start();
	include $file;

	return (string) ob_get_clean();
}
