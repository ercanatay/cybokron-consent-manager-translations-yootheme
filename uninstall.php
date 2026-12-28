<?php
/**
 * Uninstall script for Cybokron Consent Manager Translations for YOOtheme Pro
 *
 * This file runs when the plugin is uninstalled from WordPress.
 * It removes all plugin data from the database.
 *
 * @package CYBOCOMA_Consent_Translations
 */

// If uninstall not called from WordPress, exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
	exit;
}

$cybocoma_cron_hook = 'cybocoma_updater_cron_check';

/**
 * Delete locale-scoped options and snapshot options.
 *
 * @return void
 */
function cybocoma_delete_scoped_options() {
	global $wpdb;

	$patterns = [
		'cybocoma_consent_translations__%',
		'cybocoma_consent_translations_snapshots__%',
		'yt_consent_translations__%',
		'yt_consent_translations_snapshots__%'
	];

	foreach ($patterns as $pattern) {
		$escaped = $wpdb->esc_like(str_replace('%', '', $pattern)) . '%';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time uninstall cleanup of wildcard option names.
		$rows = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
				$escaped
			)
		);

		if (!is_array($rows)) {
			continue;
		}

		foreach ($rows as $option_name) {
			delete_option($option_name);
		}
	}
}

/**
 * Remove all plugin data of the current site.
 *
 * @param string $cron_hook Updater cron hook name.
 * @return void
 */
function cybocoma_uninstall_site($cron_hook) {
	if (function_exists('wp_unschedule_hook')) {
		wp_unschedule_hook($cron_hook);
	} else {
		$timestamp = wp_next_scheduled($cron_hook);
		while ($timestamp) {
			wp_unschedule_event($timestamp, $cron_hook);
			$timestamp = wp_next_scheduled($cron_hook);
		}
	}

	delete_option('cybocoma_consent_translations');
	delete_option('cybocoma_health_report');
	delete_option('cybocoma_updater_settings');
	delete_option('cybocoma_updater_state');
	delete_transient('cybocoma_updater_refresh_lock');

	// Option names used before 1.3.13.
	delete_option('yt_consent_translations');
	delete_option('ytct_health_report');
	delete_option('ytct_updater_settings');
	delete_option('ytct_updater_state');

	cybocoma_delete_scoped_options();
}

if (is_multisite()) {
	// get_sites() returns 100 sites by default, so walk through all pages.
	$cybocoma_offset = 0;
	do {
		$cybocoma_sites = get_sites([
			'fields' => 'ids',
			'number' => 100,
			'offset' => $cybocoma_offset,
			'orderby' => 'id'
		]);

		foreach ($cybocoma_sites as $cybocoma_blog_id) {
			switch_to_blog($cybocoma_blog_id);
			cybocoma_uninstall_site($cybocoma_cron_hook);
			restore_current_blog();
		}

		$cybocoma_offset += 100;
	} while (count($cybocoma_sites) === 100);
} else {
	cybocoma_uninstall_site($cybocoma_cron_hook);
}
