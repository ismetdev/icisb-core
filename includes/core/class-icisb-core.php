<?php
/**
 * Loader and version upgrade.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads modules where they are needed and runs once-per-version tasks.
 */
final class ICISB_Core {

	/** Option that holds the last version the upgrade tasks ran for. */
	const VERSION_OPTION = 'icisb_core_version';

	/**
	 * Load modules and add the core hooks.
	 */
	public static function load() {
		require_once ICISB_CORE_DIR . 'includes/core/helpers.php';
		require_once ICISB_CORE_DIR . 'includes/admin/error-log.php';
		require_once ICISB_CORE_DIR . 'includes/programmes/post-type.php';
		require_once ICISB_CORE_DIR . 'includes/programmes/query.php';
		require_once ICISB_CORE_DIR . 'includes/events/query.php';
		require_once ICISB_CORE_DIR . 'includes/media/uploads.php';
		require_once ICISB_CORE_DIR . 'includes/media/approval.php';
		require_once ICISB_CORE_DIR . 'includes/partners/post-type.php';
		require_once ICISB_CORE_DIR . 'includes/partners/query.php';
		require_once ICISB_CORE_DIR . 'includes/entries/post-type.php';
		require_once ICISB_CORE_DIR . 'includes/entries/data.php';
		require_once ICISB_CORE_DIR . 'includes/entries/retention.php';
		require_once ICISB_CORE_DIR . 'includes/entries/privacy.php';
		require_once ICISB_CORE_DIR . 'includes/forms/schema.php';
		require_once ICISB_CORE_DIR . 'includes/forms/rate-limit.php';
		require_once ICISB_CORE_DIR . 'includes/forms/mailer.php';
		require_once ICISB_CORE_DIR . 'includes/forms/handler.php';
		require_once ICISB_CORE_DIR . 'includes/forms/rest.php';
		require_once ICISB_CORE_DIR . 'includes/redirects/redirects.php';
		require_once ICISB_CORE_DIR . 'includes/core/api.php';
		require_once ICISB_CORE_DIR . 'includes/services/post-types.php';
		require_once ICISB_CORE_DIR . 'includes/services/schema.php';
		require_once ICISB_CORE_DIR . 'includes/people/post-type.php';
		require_once ICISB_CORE_DIR . 'includes/templates/loader.php';
		require_once ICISB_CORE_DIR . 'includes/shortcodes/register.php';

		icisb_error_log_register_handlers();

		if ( is_admin() ) {
			require_once ICISB_CORE_DIR . 'includes/admin/error-log-page.php';
			require_once ICISB_CORE_DIR . 'includes/admin/settings.php';
			require_once ICISB_CORE_DIR . 'includes/admin/export-import.php';
			require_once ICISB_CORE_DIR . 'includes/programmes/meta-box.php';
			require_once ICISB_CORE_DIR . 'includes/programmes/admin-columns.php';
			require_once ICISB_CORE_DIR . 'includes/events/meta-box.php';
			require_once ICISB_CORE_DIR . 'includes/admin/media-field.php';
			require_once ICISB_CORE_DIR . 'includes/services/meta-box.php';
			require_once ICISB_CORE_DIR . 'includes/services/save.php';
			require_once ICISB_CORE_DIR . 'includes/services/admin-columns.php';
			require_once ICISB_CORE_DIR . 'includes/services/yoast.php';
			require_once ICISB_CORE_DIR . 'includes/people/meta-box.php';
			require_once ICISB_CORE_DIR . 'includes/partners/meta-box.php';
			require_once ICISB_CORE_DIR . 'includes/entries/admin.php';
			require_once ICISB_CORE_DIR . 'includes/entries/export.php';
			require_once ICISB_CORE_DIR . 'includes/redirects/admin.php';
			require_once ICISB_CORE_DIR . 'includes/admin/sample-data.php';
			require_once ICISB_CORE_DIR . 'includes/admin/help-page.php';
		}

		// Update checks run in the admin area and in scheduled tasks, never on public pages.
		if ( is_admin() || wp_doing_cron() ) {
			require_once ICISB_CORE_DIR . 'includes/core/updater.php';
		}

		if ( ! is_admin() ) {
			require_once ICISB_CORE_DIR . 'includes/schema/pieces.php';
			require_once ICISB_CORE_DIR . 'includes/schema/yoast.php';
			require_once ICISB_CORE_DIR . 'includes/schema/fallback.php';
		}

		register_activation_hook( ICISB_CORE_FILE, array( __CLASS__, 'activate' ) );
		register_deactivation_hook( ICISB_CORE_FILE, array( __CLASS__, 'deactivate' ) );

		// Late, so post types registered on init exist before the flush.
		add_action( 'init', array( __CLASS__, 'maybe_upgrade' ), 99 );
	}

	/**
	 * Make the upgrade tasks run again on the next request.
	 */
	public static function activate() {
		delete_option( self::VERSION_OPTION );
	}

	/**
	 * Stop the daily job. No data is deleted.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'icisb_daily_retention' );
	}

	/**
	 * Create tables and roles and flush rewrite rules once per plugin version.
	 */
	public static function maybe_upgrade() {
		if ( get_option( self::VERSION_OPTION ) === ICISB_CORE_VERSION ) {
			return;
		}

		require_once ICISB_CORE_DIR . 'includes/admin/roles.php';

		icisb_add_roles();
		icisb_error_log_create_table();
		icisb_seed_post_categories();
		icisb_seed_sectors();
		icisb_seed_person_groups();
		icisb_seed_redirects();
		icisb_update_redirects_v2();
		flush_rewrite_rules( false );
		update_option( self::VERSION_OPTION, ICISB_CORE_VERSION );
	}
}
