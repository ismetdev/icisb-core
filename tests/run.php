<?php
/**
 * Manual test runner for a local copy of the site. Not part of the release zip.
 *
 * Usage: php tests/run.php <path to wp-load.php> <site host> [name filter]
 *
 * It loads WordPress, then runs every tests/test-*.php file. Tests create their own
 * temporary content and remove it. Run it only on a local copy, never on live.
 *
 * @package ICISB_Core
 */

// phpcs:disable WordPress -- command line test script.

if ( 'cli' !== PHP_SAPI || empty( $argv[1] ) || empty( $argv[2] ) ) {
	exit( "Usage: php tests/run.php <path to wp-load.php> <site host> [name filter]\n" );
}

$_SERVER['HTTP_HOST'] = $argv[2];

require $argv[1];

$GLOBALS['icisb_test_pass'] = 0;
$GLOBALS['icisb_test_fail'] = 0;

/**
 * Record one check.
 *
 * @param string $name      What is checked.
 * @param bool   $condition Pass when true.
 * @param string $detail    Shown on failure.
 */
function t( $name, $condition, $detail = '' ) {
	if ( $condition ) {
		++$GLOBALS['icisb_test_pass'];
		return;
	}

	++$GLOBALS['icisb_test_fail'];
	echo "FAIL: $name $detail\n";
}

$filter = isset( $argv[3] ) ? $argv[3] : '';

foreach ( glob( __DIR__ . '/test-*.php' ) as $file ) {
	if ( '' !== $filter && false === strpos( basename( $file ), $filter ) ) {
		continue;
	}

	echo 'Running ' . basename( $file ) . "\n";
	include $file;
}

echo 'passed=' . $GLOBALS['icisb_test_pass'] . ' failed=' . $GLOBALS['icisb_test_fail'] . "\n";

exit( $GLOBALS['icisb_test_fail'] ? 1 : 0 );
