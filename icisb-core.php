<?php
/**
 * Plugin Name:       ICISB Core
 * Description:       Data and logic for the IIUM Consultancy and Innovation Sdn. Bhd. website.
 * Version:           2.0.0-dev
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            IIUM Consultancy and Innovation Sdn. Bhd.
 * License:           GPL-2.0-or-later
 * Text Domain:       icisb-core
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ICISB_CORE_VERSION', '2.0.0-dev' );

// Integration contract version. The theme checks this before using the plugin.
define( 'ICISB_CORE_API_VERSION', 2 );

define( 'ICISB_CORE_FILE', __FILE__ );
define( 'ICISB_CORE_DIR', plugin_dir_path( __FILE__ ) );

require_once ICISB_CORE_DIR . 'includes/core/class-icisb-core.php';

ICISB_Core::load();
