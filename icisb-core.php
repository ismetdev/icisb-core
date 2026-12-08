<?php
/**
 * Plugin Name:       ICISB Core
 * Description:       Data and logic for the IIUM Consultancy and Innovation Sdn. Bhd. website.
 * Version:           0.1.0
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

define( 'ICISB_CORE_VERSION', '0.1.0' );

// Integration contract version. The theme checks this before using the plugin.
define( 'ICISB_CORE_API_VERSION', 1 );
