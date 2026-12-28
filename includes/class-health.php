<?php
/**
 * Compatibility and quality health reporting.
 *
 * @package CYBOCOMA_Consent_Translations
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Class CYBOCOMA_Health
 */
class CYBOCOMA_Health {

	/**
	 * Health report option key.
	 */
	const OPTION_NAME = 'cybocoma_health_report';

	/**
	 * In-request mutable report.
	 *
	 * @var array|null
	 */
	private static $report = null;

	/**
	 * Dirty flag for persistence.
	 *
	 * @var bool
	 */
	private static $dirty = false;

	/**
	 * Theme files that hold the consent source strings, relative to the theme directory.
	 */
	const CONSENT_FILES = [
		'templates/consent.php',
		'packages/theme-wordpress/src/Listener/LoadThemeI18n.php'
	];

	/**
	 * Minimum interval between DB persists (in seconds).
	 */
	const PERSIST_INTERVAL = 3600;

	/**
	 * Register lifecycle hooks.
	 *
	 * @return void
	 */
	public static function boot() {
		add_action('shutdown', [__CLASS__, 'persist']);
	}

	/**
	 * Get default report payload.
	 *
	 * @return array
	 */
	private static function get_default_report() {
		return [
			'last_checked_at' => '',
			'last_match_at' => '',
			'matched_count' => 0,
			'unmatched_count' => 0,
			'unmatched_strings' => [],
			'plugin_version' => CYBOCOMA_VERSION,
			'theme_version' => ''
		];
	}

	/**
	 * Load report from option.
	 *
	 * @return array
	 */
	public static function get_report() {
		if (self::$report !== null) {
			return self::$report;
		}

		$report = get_option(self::OPTION_NAME, []);
		if (!is_array($report)) {
			$report = [];
		}

		$report = wp_parse_args($report, self::get_default_report());

		if (!is_array($report['unmatched_strings'])) {
			$report['unmatched_strings'] = [];
		}

		// Findings of another plugin version may already be fixed.
		if ($report['plugin_version'] !== CYBOCOMA_VERSION) {
			$report = self::get_default_report();
			self::$dirty = true;
		}

		self::$report = $report;
		return self::$report;
	}

	/**
	 * Record a successful string match.
	 *
	 * @return void
	 */
	public static function record_match() {
		$report = self::get_report();
		$report['matched_count'] = isset($report['matched_count']) ? (int) $report['matched_count'] + 1 : 1;
		$report['last_match_at'] = gmdate('c');
		$report['last_checked_at'] = gmdate('c');
		$report['plugin_version'] = CYBOCOMA_VERSION;
		self::$report = $report;
		self::$dirty = true;
	}

	/**
	 * Record an unmatched but consent-related string.
	 *
	 * @param string $original Original gettext source.
	 * @return void
	 */
	public static function record_unmatched($original) {
		// Admin and customizer labels are not consent texts.
		if (is_admin() || !self::looks_like_consent_string($original)) {
			return;
		}

		$original = trim((string) $original);
		if ($original === '') {
			return;
		}

		$report = self::get_report();
		$report['unmatched_count'] = isset($report['unmatched_count']) ? (int) $report['unmatched_count'] + 1 : 1;
		$report['last_checked_at'] = gmdate('c');
		$report['plugin_version'] = CYBOCOMA_VERSION;

		if (!isset($report['unmatched_strings'][$original])) {
			if (count($report['unmatched_strings']) < 20) {
				$report['unmatched_strings'][$original] = 1;
			}
		} else {
			$report['unmatched_strings'][$original] = (int) $report['unmatched_strings'][$original] + 1;
		}

		self::$report = $report;
		self::$dirty = true;
	}

	/**
	 * Determine whether a string is likely consent-related.
	 *
	 * @param string $original Original source.
	 * @return bool
	 */
	private static function looks_like_consent_string($original) {
		$original = strtolower((string) $original);
		if ($original === '') {
			return false;
		}

		$keywords = [
			'cookie',
			'privacy',
			'consent',
			'functional',
			'preferences',
			'statistics',
			'marketing',
			'accept',
			'reject'
		];

		foreach ($keywords as $keyword) {
			if (strpos($original, $keyword) !== false) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Start a new report when the YOOtheme version changed.
	 *
	 * @param string $theme_version Installed parent theme version.
	 * @return void
	 */
	private static function sync_theme_version($theme_version) {
		$report = self::get_report();
		if ($report['theme_version'] === $theme_version) {
			return;
		}

		// Reports from before 1.5.3 carry no theme version; keep their data.
		if ($report['theme_version'] !== '') {
			$report = self::get_default_report();
		}

		$report['theme_version'] = $theme_version;
		self::$report = $report;
		self::$dirty = true;
		self::persist(true);
	}

	/**
	 * Look for the known source strings in the YOOtheme consent files.
	 *
	 * @param string $theme_dir Parent theme directory.
	 * @return string[]|null Keys whose source text is missing, or null when the files were not found.
	 */
	public static function find_missing_source_strings($theme_dir) {
		$source = '';
		foreach (self::CONSENT_FILES as $file) {
			$path = rtrim((string) $theme_dir, '/\\') . '/' . $file;
			if (!is_readable($path)) {
				return null;
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a local theme file.
			$source .= (string) file_get_contents($path);
		}

		$missing = [];
		foreach (CYBOCOMA_Strings::get_string_keys() as $key => $original) {
			// Match the whole PHP literal, otherwise "Save" would match any word containing it.
			if (strpos($source, "'" . $original . "'") === false && strpos($source, '"' . addcslashes($original, '"') . '"') === false) {
				$missing[] = $key;
			}
		}

		return $missing;
	}

	/**
	 * Build compatibility health summary.
	 *
	 * @param bool $enabled Whether plugin translations are enabled.
	 * @param bool $scan_theme Whether to compare the known strings with the theme files.
	 * @return array
	 */
	public static function build_summary($enabled = true, $scan_theme = false) {
		$parent_theme = wp_get_theme(get_template());
		self::sync_theme_version(is_object($parent_theme) ? (string) $parent_theme->get('Version') : '');

		$report = self::get_report();
		$issues = [];
		$warnings = [];

		$theme = wp_get_theme();
		$theme_name = is_object($theme) ? (string) $theme->get('Name') : '';
		$template = is_object($theme) ? (string) $theme->get_template() : '';
		$is_yootheme = stripos($theme_name, 'yootheme') !== false || stripos($template, 'yootheme') !== false;

		if (!$is_yootheme) {
			$warnings[] = __('Active theme does not appear to be YOOtheme. Translation interception may stay inactive.', 'cybokron-consent-manager-translations-yootheme');
		}

		if ($enabled && (int) $report['matched_count'] === 0) {
			$warnings[] = __('No matching consent strings have been intercepted yet. Open a frontend page with the consent banner to verify compatibility.', 'cybokron-consent-manager-translations-yootheme');
		}

		if (!empty($report['unmatched_strings'])) {
			$issues[] = __('Potential consent-related YOOtheme source strings were detected but not matched by this plugin. YOOtheme may have changed wording.', 'cybokron-consent-manager-translations-yootheme');

			foreach (array_keys($report['unmatched_strings']) as $unmatched) {
				$issues[] = sprintf(
					/* translators: %s: YOOtheme source text. */
					__('Not matched: "%s"', 'cybokron-consent-manager-translations-yootheme'),
					$unmatched
				);
			}
		}

		if ($scan_theme && $is_yootheme) {
			$missing = self::find_missing_source_strings(get_template_directory());
			if ($missing === null) {
				$warnings[] = __('The YOOtheme consent files were not found, so the source strings could not be compared.', 'cybokron-consent-manager-translations-yootheme');
			} else {
				foreach ($missing as $key) {
					$issues[] = sprintf(
						/* translators: 1: field label, 2: expected source text. */
						__('%1$s: source text not found in YOOtheme: "%2$s"', 'cybokron-consent-manager-translations-yootheme'),
						CYBOCOMA_Strings::get_key_label($key),
						CYBOCOMA_Strings::get_original($key)
					);
				}
			}
		}

		$status = 'healthy';
		if (!empty($issues)) {
			$status = 'warning';
		} elseif (!empty($warnings)) {
			$status = 'notice';
		}

		return [
			'status' => $status,
			'issues' => $issues,
			'warnings' => $warnings,
			'report' => $report,
			'is_yootheme' => $is_yootheme,
			'checked_at' => gmdate('c')
		];
	}

	/**
	 * Check whether enough time has passed since last persist.
	 *
	 * @return bool
	 */
	private static function should_persist() {
		$last = isset(self::$report['last_persisted_at']) ? (string) self::$report['last_persisted_at'] : '';
		if ($last === '') {
			return true;
		}

		$last_ts = strtotime($last);
		if ($last_ts === false) {
			return true;
		}

		return (time() - $last_ts) >= self::PERSIST_INTERVAL;
	}

	/**
	 * Persist report if modified and interval has elapsed.
	 *
	 * @param bool $force Force persist regardless of interval.
	 * @return void
	 */
	public static function persist($force = false) {
		if (!self::$dirty || self::$report === null) {
			return;
		}

		if (!$force && !self::should_persist()) {
			return;
		}

		// An empty report must not delay the first real result.
		self::$report['last_persisted_at'] = self::$report['last_checked_at'] === '' ? '' : gmdate('c');
		update_option(self::OPTION_NAME, self::$report, false);
		self::$dirty = false;
	}

	/**
	 * Reset collected health stats.
	 *
	 * @return void
	 */
	public static function reset_report() {
		self::$report = self::get_default_report();
		self::$dirty = true;
	}
}
