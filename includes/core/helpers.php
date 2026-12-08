<?php
/**
 * Small shared helpers.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether a file belongs to this plugin.
 *
 * @param string $file Absolute file path.
 * @return bool
 */
function icisb_is_plugin_file( $file ) {
	return str_starts_with( wp_normalize_path( $file ), wp_normalize_path( ICISB_CORE_DIR ) );
}
