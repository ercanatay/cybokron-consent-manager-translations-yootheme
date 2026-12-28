<?php
/**
 * Translator class - handles gettext filtering
 *
 * @package CYBOCOMA_Consent_Translations
 */

// Prevent direct access
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Class CYBOCOMA_Translator
 * Filters YOOtheme consent manager strings
 */
class CYBOCOMA_Translator {

	/**
	 * Single instance
	 */
	private static $instance = null;

	/**
	 * Plugin options, keyed by locale
	 *
	 * The locale can change within a request (Polylang, switch_to_locale()).
	 */
	private $options = [];

	/**
	 * Active translation sets, keyed by locale
	 */
	private $translations = [];

	/**
	 * Original string to key mapping (cached)
	 */
	private $original_to_key = null;

	/**
	 * Get single instance
	 */
	public static function get_instance() {
		if (null === self::$instance) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 */
	private function __construct() {
		$this->init_hooks();
	}

	/**
	 * Initialize hooks
	 */
	private function init_hooks() {
		// Whether translations are enabled is checked per call, because it depends on
		// the locale and the locale may still change after this point.
		// Priority 20 to run after other plugins.
		add_filter('gettext', [$this, 'filter_gettext'], 20, 3);
		add_filter('gettext_with_context', [$this, 'filter_gettext_with_context'], 20, 4);
	}

	/**
	 * Check if translation is enabled
	 *
	 * @return bool
	 */
	public function is_enabled() {
		$options = $this->get_options(get_locale());
		return isset($options['enabled']) ? (bool) $options['enabled'] : true;
	}

	/**
	 * Get plugin options for a locale
	 *
	 * @param string $locale WordPress locale.
	 * @return array
	 */
	private function get_options($locale) {
		if (!isset($this->options[$locale])) {
			$this->options[$locale] = CYBOCOMA_Options::get_options($locale);
		}
		return $this->options[$locale];
	}

	/**
	 * Get active translation set for a locale
	 *
	 * @param string $locale WordPress locale.
	 * @return array {
	 *     @type array $strings     Final strings by key.
	 *     @type array $preset      Preset strings by key; empty when the locale has no preset.
	 *     @type bool  $approximate Whether the preset only approximates the locale.
	 * }
	 */
	private function get_translations($locale) {
		if (!isset($this->translations[$locale])) {
			$options = $this->get_options($locale);
			$language = isset($options['language']) ? $options['language'] : 'en';
			$custom_strings = isset($options['custom_strings']) && is_array($options['custom_strings']) ? $options['custom_strings'] : [];
			$approximate = false;

			// In auto mode a locale without a preset keeps YOOtheme's own translation.
			if ($language === 'auto') {
				$language = (string) CYBOCOMA_Strings::match_language_from_locale($locale);
				$approximate = CYBOCOMA_Strings::is_approximate_locale($locale);
			}

			$preset = $language === '' ? [] : CYBOCOMA_Strings::get_translations($language);
			$strings = $preset;

			// Override with any custom strings
			foreach ($custom_strings as $key => $value) {
				if (!empty($value)) {
					$strings[$key] = $value;
				}
			}

			/**
			 * Filter final translation map before gettext interception.
			 *
			 * @param array  $strings  Active translations. Holds only custom strings when no preset matches the locale.
			 * @param string $language Active language code. Empty string when no preset matches the locale.
			 * @param array  $options  Plugin options for current locale.
			 */
			$strings = apply_filters('cybocoma_translations', $strings, $language, $options);

			$this->translations[$locale] = [
				'strings' => is_array($strings) ? $strings : [],
				'preset' => $preset,
				'approximate' => $approximate
			];
		}
		return $this->translations[$locale];
	}

	/**
	 * Get original string to key mapping
	 *
	 * @return array
	 */
	private function get_original_to_key_map() {
		if (null === $this->original_to_key) {
			$this->original_to_key = [];
			$string_keys = CYBOCOMA_Strings::get_string_keys();
			
			foreach ($string_keys as $key => $original) {
				$this->original_to_key[$original] = $key;
			}
		}
		return $this->original_to_key;
	}

	/**
	 * Filter gettext - main translation hook
	 *
	 * @param string $translated Translated text
	 * @param string $original Original text
	 * @param string $domain Text domain
	 * @return string
	 */
	public function filter_gettext($translated, $original, $domain) {
		// Early return if not yootheme domain
		if ($domain !== 'yootheme') {
			return $translated;
		}

		if (!$this->is_enabled()) {
			return $translated;
		}

		// Get key for this original string
		$map = $this->get_original_to_key_map();

		if (!isset($map[$original])) {
			CYBOCOMA_Health::record_unmatched($original);
			return $translated;
		}

		$key = $map[$original];
		$set = $this->get_translations(get_locale());
		CYBOCOMA_Health::record_match();

		if (empty($set['strings'][$key])) {
			return $translated;
		}

		$value = $this->prepare_output($key, $set['strings'][$key]);
		$preset = $this->prepare_output($key, isset($set['preset'][$key]) ? $set['preset'][$key] : '');

		// An unusable override falls back to the preset, then to YOOtheme.
		if ($value === '') {
			$value = $preset;
		}

		if ($value === '') {
			return $translated;
		}

		// An approximate preset must not replace a real YOOtheme translation.
		if ($set['approximate'] && $value === $preset && $translated !== $original) {
			return $translated;
		}

		return $value;
	}

	/**
	 * Sanitize a string for output
	 *
	 * @param string $key String key.
	 * @param mixed  $value Raw value.
	 * @return string Safe value, or an empty string when it cannot be used.
	 */
	private function prepare_output($key, $value) {
		if (!is_scalar($value) || empty($value)) {
			return '';
		}

		$value = wp_kses((string) $value, CYBOCOMA_Strings::get_allowed_html());

		// YOOtheme passes link strings to sprintf(); a stray "%" is fatal on PHP 8.
		if (CYBOCOMA_Strings::has_placeholder($key) && !CYBOCOMA_Strings::is_valid_link_format($value)) {
			return '';
		}

		return $value;
	}

	/**
	 * Filter gettext with context
	 *
	 * @param string $translated Translated text
	 * @param string $original Original text
	 * @param string $context Context
	 * @param string $domain Text domain
	 * @return string
	 */
	public function filter_gettext_with_context($translated, $original, $context, $domain) {
		// Early return if not yootheme domain
		if ($domain !== 'yootheme') {
			return $translated;
		}

		// Use same logic as regular gettext
		return $this->filter_gettext($translated, $original, $domain);
	}

	/**
	 * Clear cached data (call after saving options)
	 */
	public function clear_cache() {
		$this->options = [];
		$this->translations = [];
		$this->original_to_key = null;
	}

	/**
	 * Get current active language
	 *
	 * @return string
	 */
	public function get_active_language() {
		$options = $this->get_options(get_locale());
		return isset($options['language']) ? $options['language'] : 'en';
	}
}
