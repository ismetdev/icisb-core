<?php
/**
 * Plugin updates from GitHub releases.
 *
 * Uses the bundled Plugin Update Checker library (MIT licence). It reads the
 * public releases of ismetdev/icisb-core and installs the icisb-core.zip asset,
 * so the folder name stays icisb-core. No token is needed.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Public repository that holds the releases. */
const ICISB_UPDATE_REPOSITORY = 'https://github.com/ismetdev/icisb-core/';

add_action( 'plugins_loaded', 'icisb_start_update_checker' );

/**
 * Start the checker. A failure here must never break the site.
 */
function icisb_start_update_checker() {
	$library = ICISB_CORE_DIR . 'lib/plugin-update-checker/plugin-update-checker.php';

	if ( ! is_readable( $library ) ) {
		return;
	}

	try {
		require_once $library;

		$checker = \YahnisElsts\PluginUpdateChecker\v6\PucFactory::buildUpdateChecker(
			ICISB_UPDATE_REPOSITORY,
			ICISB_CORE_FILE,
			'icisb-core'
		);

		// Install the release zip file, not the source archive.
		$checker->getVcsApi()->enableReleaseAssets( '/^icisb-core\.zip$/i' );
	} catch ( Throwable $error ) {
		return;
	}
}
