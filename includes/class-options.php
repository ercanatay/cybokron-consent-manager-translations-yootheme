<?php
/**
 * Options storage helper with locale scope and snapshots.
 *
 * @package CYBOCOMA_Consent_Translations
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Class CYBOCOMA_Options
 */
class CYBOCOMA_Options {

	/**
	 * Maximum snapshot count retained per locale.
	 */
	const MAX_SNAPSHOTS = 20;

	/**
	 * Maximum length of a locale code accepted from requests.
	 */
	const MAX_LOCALE_LENGTH = 20;

	/**
	 * Cache group used for expensive option scans.
	 */
	const CACHE_GROUP = 'cybocoma_options';

	/**
	 * Get normalized locale code.
	 *
	 * @param string $locale Locale value.
	 * @return string
	 */
	public static function normalize_locale($locale) {
		if (!is_string($locale) || $locale === '') {
			$locale = get_locale();
		}

		$locale = str_replace('-', '_', $locale);
		$locale = preg_replace('/[^a-zA-Z0-9_]/', '', $locale);

		if (!is_string($locale) || $locale === '') {
			return 'en_US';
		}

		return $locale;
	}

	/**
	 * Check whether a requested locale can be used as a settings scope.
	 *
	 * Option names are limited to 191 characters, and every scope creates its own
	 * options, so arbitrary values must not reach storage.
	 *
	 * @param string $locale Locale value.
	 * @return bool
	 */
	public static function is_valid_locale($locale) {
		if (!is_string($locale) || $locale === '') {
			return false;
		}

		// The site locale is always usable, whatever its format.
		if (self::normalize_locale($locale) === self::normalize_locale(get_locale())) {
			return true;
		}

		return strlen($locale) <= self::MAX_LOCALE_LENGTH
			&& preg_match('/^[a-z]{2,3}(?:[_-][a-z0-9]+)*$/iD', $locale) === 1;
	}

	/**
	 * Get default options payload.
	 *
	 * @return array
	 */
	public static function get_default_options() {
		return [
			'enabled' => true,
			'language' => 'auto',
			'custom_strings' => [],
			'updated_at' => gmdate('c')
		];
	}

	/**
	 * Get locale-scoped option name.
	 *
	 * @param string $locale Locale value.
	 * @return string
	 */
	public static function get_option_name($locale = '') {
		$normalized = strtolower(self::normalize_locale($locale));
		$normalized = str_replace('__', '_', $normalized);
		return CYBOCOMA_OPTION_NAME . '__' . sanitize_key($normalized);
	}

	/**
	 * Get snapshot option name.
	 *
	 * @param string $locale Locale value.
	 * @return string
	 */
	public static function get_snapshot_option_name($locale = '') {
		$normalized = strtolower(self::normalize_locale($locale));
		$normalized = str_replace('__', '_', $normalized);
		return CYBOCOMA_OPTION_NAME . '_snapshots__' . sanitize_key($normalized);
	}

	/**
	 * Sanitize options payload.
	 *
	 * @param array $options Options payload.
	 * @return array
	 */
	public static function sanitize_options($options) {
		$defaults = self::get_default_options();
		if (!is_array($options)) {
			return $defaults;
		}

		$enabled = isset($options['enabled']) ? (bool) $options['enabled'] : true;
		$language = isset($options['language']) && is_scalar($options['language']) ? sanitize_text_field((string) $options['language']) : 'auto';
		$language = CYBOCOMA_Strings::is_valid_language($language) ? $language : 'auto';

		$custom_strings = [];
		if (isset($options['custom_strings']) && is_array($options['custom_strings'])) {
			$valid_keys = CYBOCOMA_Strings::get_string_keys();
			foreach ($options['custom_strings'] as $key => $value) {
				if (!isset($valid_keys[$key]) || !is_scalar($value)) {
					continue;
				}

				$value = wp_kses((string) $value, CYBOCOMA_Strings::get_allowed_html());
				if ($value !== '') {
					$custom_strings[$key] = $value;
				}
			}
		}

		return [
			'enabled' => $enabled,
			'language' => $language,
			'custom_strings' => $custom_strings,
			'updated_at' => gmdate('c')
		];
	}

	/**
	 * Get options for locale.
	 * Falls back to legacy global option for backward compatibility.
	 *
	 * @param string $locale Locale value.
	 * @return array
	 */
	public static function get_options($locale = '') {
		$option_name = self::get_option_name($locale);
		$defaults = self::get_default_options();
		$options = get_option($option_name, null);

		if (!is_array($options)) {
			$legacy = get_option(CYBOCOMA_OPTION_NAME, null);
			if (is_array($legacy)) {
				$options = $legacy;
			}
		}

		if (!is_array($options)) {
			$options = $defaults;
		}

		return self::sanitize_options($options);
	}

	/**
	 * Update options for locale and create snapshot.
	 *
	 * The state being replaced is kept as a "before_change" snapshot unless the
	 * newest snapshot already holds it.
	 *
	 * @param array  $options Options payload.
	 * @param string $locale Locale value.
	 * @param string $label Snapshot label.
	 * @return array|null Stored options, or null when the database write failed.
	 */
	public static function update_options($options, $locale = '', $label = 'manual_save') {
		$sanitized = self::sanitize_options($options);
		$option_name = self::get_option_name($locale);

		if (is_array(get_option($option_name, null)) || is_array(get_option(CYBOCOMA_OPTION_NAME, null))) {
			self::append_snapshot(self::get_options($locale), $locale, 'before_change');
		}

		// update_option() also returns false when the value is unchanged.
		if (!update_option($option_name, $sanitized) && get_option($option_name, null) !== $sanitized) {
			return null;
		}

		wp_cache_delete('all_locale_options', self::CACHE_GROUP);

		self::append_snapshot($sanitized, $locale, $label);

		return $sanitized;
	}

	/**
	 * Delete options for locale.
	 *
	 * @param string $locale Locale value.
	 * @return void
	 */
	public static function delete_options($locale = '') {
		delete_option(self::get_option_name($locale));
		wp_cache_delete('all_locale_options', self::CACHE_GROUP);
	}

	/**
	 * Check whether two sanitized option payloads hold the same settings.
	 *
	 * @param array $left First payload.
	 * @param array $right Second payload.
	 * @return bool
	 */
	private static function is_same_content($left, $right) {
		unset($left['updated_at'], $right['updated_at']);
		ksort($left['custom_strings']);
		ksort($right['custom_strings']);
		return $left === $right;
	}

	/**
	 * Append snapshot entry. Skipped when the newest snapshot has the same content.
	 *
	 * @param array  $options Options payload.
	 * @param string $locale Locale value.
	 * @param string $label Snapshot label.
	 * @return void
	 */
	public static function append_snapshot($options, $locale = '', $label = 'manual_save') {
		$snapshot_name = self::get_snapshot_option_name($locale);
		$snapshots = get_option($snapshot_name, []);

		if (!is_array($snapshots)) {
			$snapshots = [];
		}

		$options = self::sanitize_options($options);
		$latest = reset($snapshots);
		if (is_array($latest) && isset($latest['options']) && self::is_same_content(self::sanitize_options($latest['options']), $options)) {
			return;
		}

		$entry = [
			'id' => wp_generate_uuid4(),
			'created_at' => gmdate('c'),
			'label' => sanitize_key((string) $label),
			'options' => $options
		];

		array_unshift($snapshots, $entry);
		$snapshots = array_slice($snapshots, 0, self::MAX_SNAPSHOTS);

		update_option($snapshot_name, $snapshots, false);
	}

	/**
	 * Get snapshots list for locale.
	 *
	 * @param string $locale Locale value.
	 * @return array
	 */
	public static function get_snapshots($locale = '') {
		$snapshot_name = self::get_snapshot_option_name($locale);
		$snapshots = get_option($snapshot_name, []);

		if (!is_array($snapshots)) {
			return [];
		}

		$clean = [];
		foreach ($snapshots as $snapshot) {
			if (!is_array($snapshot) || !isset($snapshot['id']) || !isset($snapshot['options'])) {
				continue;
			}

			$clean[] = [
				'id' => sanitize_text_field((string) $snapshot['id']),
				'created_at' => isset($snapshot['created_at']) ? sanitize_text_field((string) $snapshot['created_at']) : '',
				'label' => isset($snapshot['label']) ? sanitize_key((string) $snapshot['label']) : 'unknown',
				'options' => self::sanitize_options($snapshot['options'])
			];
		}

		return $clean;
	}

	/**
	 * Get a readable, translated title for a stored snapshot label.
	 *
	 * @param string $label Snapshot label key.
	 * @return string
	 */
	public static function get_snapshot_title($label) {
		$titles = [
			'manual_save' => __('Manual save', 'cybokron-consent-manager-translations-yootheme'),
			'before_change' => __('Before change', 'cybokron-consent-manager-translations-yootheme'),
			'import' => __('Import', 'cybokron-consent-manager-translations-yootheme'),
			'reset_default' => __('Reset to Default', 'cybokron-consent-manager-translations-yootheme'),
			'copy_locale' => __('Copy From Locale', 'cybokron-consent-manager-translations-yootheme'),
			'rollback' => __('Restore Snapshot', 'cybokron-consent-manager-translations-yootheme'),
			'activation' => __('Plugin activation', 'cybokron-consent-manager-translations-yootheme')
		];

		return isset($titles[$label]) ? $titles[$label] : ucfirst(str_replace('_', ' ', (string) $label));
	}

	/**
	 * Get a single snapshot by ID.
	 *
	 * @param string $snapshot_id Snapshot ID.
	 * @param string $locale Locale value.
	 * @return array|null
	 */
	public static function get_snapshot($snapshot_id, $locale = '') {
		$snapshot_id = sanitize_text_field((string) $snapshot_id);
		if ($snapshot_id === '') {
			return null;
		}

		foreach (self::get_snapshots($locale) as $snapshot) {
			if ($snapshot['id'] === $snapshot_id) {
				return $snapshot;
			}
		}

		return null;
	}

	/**
	 * Restore snapshot by ID.
	 *
	 * @param string $snapshot_id Snapshot ID.
	 * @param string $locale Locale value.
	 * @return array|null Restored options, or null when missing or not writable.
	 */
	public static function restore_snapshot($snapshot_id, $locale = '') {
		$snapshot = self::get_snapshot($snapshot_id, $locale);
		return $snapshot === null ? null : self::update_options($snapshot['options'], $locale, 'rollback');
	}

	/**
	 * Get summary for all locale-scoped settings.
	 *
	 * @return array
	 */
	public static function get_all_locale_options() {
		global $wpdb;

		$cached = wp_cache_get('all_locale_options', self::CACHE_GROUP);
		if (is_array($cached)) {
			return $cached;
		}

		$results = [];
		$base = CYBOCOMA_OPTION_NAME . '__';
		$escaped = $wpdb->esc_like($base) . '%';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Wildcard lookup across locale-scoped option names requires a direct query.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s",
				$escaped
			),
			ARRAY_A
		);

		if (!is_array($rows)) {
			return [];
		}

		foreach ($rows as $row) {
			if (!isset($row['option_name'])) {
				continue;
			}

			$option_name = (string) $row['option_name'];
			$locale = substr($option_name, strlen($base));
			$locale = strtoupper(str_replace('_', '-', $locale));

			$value = maybe_unserialize($row['option_value']);
			if (!is_array($value)) {
				continue;
			}
			$results[$locale] = self::sanitize_options($value);
		}

		ksort($results);
		wp_cache_set('all_locale_options', $results, self::CACHE_GROUP, 300);
		return $results;
	}
}
