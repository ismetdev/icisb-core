<?php
/**
 * Error log for this plugin's own errors.
 *
 * Never stores personal data: no message text, URL, user, IP or stack trace.
 * Messages can carry names or form input, so none are kept.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Newest rows kept in the table. */
const ICISB_ERROR_LOG_LIMIT = 500;

/**
 * Table name.
 *
 * @return string
 */
function icisb_error_log_table() {
	global $wpdb;
	return $wpdb->prefix . 'icisb_error_log';
}

/**
 * Create or update the table.
 */
function icisb_error_log_create_table() {
	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table   = icisb_error_log_table();
	$charset = $wpdb->get_charset_collate();

	dbDelta(
		"CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			type varchar(191) NOT NULL,
			file varchar(191) NOT NULL,
			line int(10) unsigned NOT NULL,
			context varchar(10) NOT NULL,
			version varchar(20) NOT NULL,
			PRIMARY KEY  (id)
		) {$charset};"
	);
}

/**
 * Add the handlers. Both keep any handler that was there before.
 */
function icisb_error_log_register_handlers() {
	// The handler is the feature. error_reporting() is only read, never changed.
	// phpcs:disable WordPress.PHP.DevelopmentFunctions, WordPress.PHP.DiscouragedPHPFunctions
	$previous_error = set_error_handler(
		static function ( $errno, $errstr, $errfile = '', $errline = 0 ) use ( &$previous_error ) {
			// Skip errors silenced with @ or by error_reporting.
			if ( ( error_reporting() & $errno ) && icisb_is_plugin_file( $errfile ) ) {
				icisb_error_log_add( icisb_error_log_level_name( $errno ), $errfile, $errline );
			}

			if ( $previous_error ) {
				return call_user_func( $previous_error, $errno, $errstr, $errfile, $errline );
			}

			// False lets PHP handle the error as normal.
			return false;
		}
	);
	// phpcs:enable

	$previous_exception = set_exception_handler(
		static function ( $exception ) use ( &$previous_exception ) {
			$frame = icisb_error_log_plugin_frame( $exception );

			if ( $frame ) {
				icisb_error_log_add( get_class( $exception ), $frame['file'], $frame['line'] );
			}

			if ( $previous_exception ) {
				call_user_func( $previous_exception, $exception );
				return;
			}

			// Never swallow.
			throw $exception;
		}
	);
}

/**
 * First place in this plugin that the exception passed through.
 *
 * @param Throwable $exception Uncaught exception.
 * @return array|null Keys file and line, or null when the plugin is not involved.
 */
function icisb_error_log_plugin_frame( $exception ) {
	$frames = array_merge(
		array(
			array(
				'file' => $exception->getFile(),
				'line' => $exception->getLine(),
			),
		),
		$exception->getTrace()
	);

	foreach ( $frames as $frame ) {
		if ( isset( $frame['file'], $frame['line'] ) && icisb_is_plugin_file( $frame['file'] ) ) {
			return $frame;
		}
	}

	return null;
}

/**
 * Readable name for a PHP error level.
 *
 * @param int $errno Error level.
 * @return string
 */
function icisb_error_log_level_name( $errno ) {
	$names = array(
		E_WARNING           => 'Warning',
		E_NOTICE            => 'Notice',
		E_DEPRECATED        => 'Deprecated',
		E_USER_ERROR        => 'User error',
		E_USER_WARNING      => 'User warning',
		E_USER_NOTICE       => 'User notice',
		E_USER_DEPRECATED   => 'User deprecated',
		E_RECOVERABLE_ERROR => 'Recoverable error',
	);

	return $names[ $errno ] ?? 'Error ' . (int) $errno;
}

/**
 * Kind of request, without its address.
 *
 * @return string
 */
function icisb_error_log_context() {
	if ( wp_doing_cron() ) {
		return 'cron';
	}
	if ( wp_doing_ajax() ) {
		return 'ajax';
	}
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return 'rest';
	}
	return is_admin() ? 'admin' : 'front';
}

/**
 * Save one row. A failure here must not hide the original error.
 *
 * @param string $type Error level or exception class.
 * @param string $file Absolute file path inside the plugin.
 * @param int    $line Line number.
 */
function icisb_error_log_add( $type, $file, $line ) {
	global $wpdb;
	static $busy = false;

	if ( $busy || ! $wpdb ) {
		return;
	}

	$busy     = true;
	$suppress = $wpdb->suppress_errors();

	try {
		// Anonymous class names hold a full server path after a null byte.
		$type = explode( "\0", $type )[0];

		// Our own table.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$wpdb->insert(
			icisb_error_log_table(),
			array(
				'created_at' => current_time( 'mysql', true ),
				'type'       => substr( $type, 0, 191 ),
				'file'       => substr( str_replace( wp_normalize_path( ICISB_CORE_DIR ), '', wp_normalize_path( $file ) ), 0, 191 ),
				'line'       => (int) $line,
				'context'    => icisb_error_log_context(),
				'version'    => ICISB_CORE_VERSION,
			),
			array( '%s', '%s', '%s', '%d', '%s', '%s' )
		);

		if ( $wpdb->insert_id > ICISB_ERROR_LOG_LIMIT ) {
			$wpdb->query(
				$wpdb->prepare(
					'DELETE FROM %i WHERE id <= %d',
					icisb_error_log_table(),
					$wpdb->insert_id - ICISB_ERROR_LOG_LIMIT
				)
			);
		}
		// phpcs:enable
	} catch ( Throwable $ignored ) {
		unset( $ignored );
	} finally {
		$wpdb->suppress_errors( $suppress );
		$busy = false;
	}
}
