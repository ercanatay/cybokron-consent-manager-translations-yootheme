<?php
/**
 * String definitions for all supported languages
 *
 * @package CYBOCOMA_Consent_Translations
 */

// Prevent direct access
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Class CYBOCOMA_Strings
 * Contains all translation strings for supported languages
 * Translations are loaded from external JSON files for better memory management
 */
class CYBOCOMA_Strings {

	/**
	 * Maximum accepted length (in characters) of a single custom string.
	 */
	const MAX_STRING_LENGTH = 5000;

	/**
	 * HTML allowed in consent strings. Shared by storage, preview and front-end output.
	 */
	private static $allowed_html = [
		'a' => [
			'href' => true,
			'title' => true,
			'target' => true,
			'rel' => true,
		],
	];

	/**
	 * Available languages
	 */
	private static $languages = [
		'auto' => 'Auto (WordPress Default)',
		'en' => 'English',
		'zh' => '中文',
		'es' => 'Español',
		'fr' => 'Français',
		'pt' => 'Português',
		'ru' => 'Русский',
		'ja' => '日本語',
		'id' => 'Bahasa Indonesia',
		'it' => 'Italiano',
		'nl' => 'Nederlands',
		'pl' => 'Polski',
		'vi' => 'Tiếng Việt',
		'th' => 'ไทย',
		'uk' => 'Українська',
		'cs' => 'Čeština',
		'el' => 'Ελληνικά',
		'ro' => 'Română',
		'hu' => 'Magyar',
		'sv' => 'Svenska',
		'da' => 'Dansk',
		'fi' => 'Suomi',
		'nb' => 'Norsk',
		'he' => 'עברית',
		'ms' => 'Bahasa Melayu',
		'bn' => 'বাংলা',
		'fa' => 'فارسی',
		'ta' => 'தமிழ்',
		'te' => 'తెలుగు',
		'mr' => 'मराठी',
		'sw' => 'Kiswahili',
		'tl' => 'Filipino',
		'tr' => 'Türkçe',
		'hi' => 'हिन्दी',
		'ko' => '한국어',
		'ar' => 'العربية',
		'de' => 'Deutsch'
	];

	/**
	 * Preset languages that are written from right to left
	 */
	private static $rtl_languages = ['ar', 'fa', 'he'];

	/**
	 * WordPress locale to plugin language code mapping
	 */
	private static $locale_map = [
		'en_US' => 'en', 'en_GB' => 'en', 'en_AU' => 'en', 'en_CA' => 'en',
		'zh_CN' => 'zh', 'zh_TW' => 'zh', 'zh_HK' => 'zh',
		'es_ES' => 'es', 'es_MX' => 'es', 'es_AR' => 'es', 'es_CO' => 'es',
		'fr_FR' => 'fr', 'fr_CA' => 'fr', 'fr_BE' => 'fr',
		'pt_BR' => 'pt', 'pt_PT' => 'pt',
		'ru_RU' => 'ru',
		'ja' => 'ja', 'ja_JP' => 'ja',
		'id_ID' => 'id',
		'it_IT' => 'it',
		'nl_NL' => 'nl', 'nl_BE' => 'nl',
		'pl_PL' => 'pl',
		'vi' => 'vi', 'vi_VN' => 'vi',
		'th' => 'th', 'th_TH' => 'th',
		'uk' => 'uk', 'uk_UA' => 'uk',
		'cs_CZ' => 'cs',
		'el' => 'el', 'el_GR' => 'el',
		'ro_RO' => 'ro',
		'hu_HU' => 'hu',
		'sv_SE' => 'sv',
		'da_DK' => 'da',
		'fi' => 'fi', 'fi_FI' => 'fi',
		'nb_NO' => 'nb', 'nn_NO' => 'nb',
		'he_IL' => 'he',
		'ms_MY' => 'ms',
		'bn_BD' => 'bn',
		'fa_IR' => 'fa',
		'ta_IN' => 'ta', 'ta_LK' => 'ta',
		'te_IN' => 'te',
		'mr_IN' => 'mr',
		'sw' => 'sw', 'sw_KE' => 'sw',
		'tl' => 'tl', 'fil' => 'tl',
		'tr_TR' => 'tr',
		'hi_IN' => 'hi',
		'ko_KR' => 'ko',
		'ar' => 'ar', 'ar_SA' => 'ar', 'ar_AE' => 'ar', 'ar_EG' => 'ar',
		'de_DE' => 'de', 'de_AT' => 'de', 'de_CH' => 'de', 'de_DE_formal' => 'de'
	];

	/**
	 * String keys with their original English text
	 */
	private static $string_keys = [
		'banner_text' => 'We use cookies and similar technologies to improve your experience on our website.',
		'banner_link' => 'Read our <a href="%s">Privacy Policy</a>.',
		'button_accept' => 'Accept',
		'button_reject' => 'Reject',
		'button_settings' => 'Manage Settings',
		'modal_title' => 'Privacy Settings',
		'modal_content' => 'This website uses cookies and similar technologies. They are grouped into categories, which you can review and manage below. If you have accepted any non-essential cookies, you can change your preferences at any time in the settings.',
		'modal_content_link' => 'Learn more in our <a href="%s">Privacy Policy</a>.',
		'functional_title' => 'Functional',
		'preferences_title' => 'Preferences',
		'statistics_title' => 'Statistics',
		'marketing_title' => 'Marketing',
		'functional_content' => 'These technologies are required to activate the core functionality of our website.',
		'preferences_content' => 'These technologies allow our website to remember your preferences and provide you with a more personalized experience.',
		'statistics_content' => 'These technologies enable us to analyse the use of our website in order to measure and improve performance.',
		'marketing_content' => 'These technologies are used by our marketing partners to show you personalized advertisements relevant to your interests.',
		'show_services' => 'Show Services',
		'hide_services' => 'Hide Services',
		'modal_accept' => 'Accept all',
		'modal_reject' => 'Reject all',
		'modal_save' => 'Save',
		'service_text_openstreetmap' => 'Display external content from OpenStreetMap.',
		'service_text_google_maps' => 'Display external content from Google Maps.',
		'service_text_vimeo' => 'Display external content from Vimeo.',
		'service_text_youtube' => 'Display external content from YouTube.'
	];

	/**
	 * Get available languages
	 *
	 * @return array
	 */
	public static function get_languages() {
		return self::$languages;
	}

	/**
	 * Check if a language code is valid
	 *
	 * @param string $lang Language code
	 * @return bool
	 */
	public static function is_valid_language($lang) {
		return isset(self::$languages[$lang]);
	}

	/**
	 * Get preset languages that are written from right to left
	 *
	 * @return string[]
	 */
	public static function get_rtl_languages() {
		return self::$rtl_languages;
	}

	/**
	 * Check if a preset language is written from right to left
	 *
	 * @param string $lang Language code
	 * @return bool
	 */
	public static function is_rtl_language($lang) {
		return in_array($lang, self::$rtl_languages, true);
	}

	/**
	 * Locales whose preset is written in a related script or variant.
	 *
	 * The Chinese preset uses Simplified characters, so for these locales it only
	 * fills strings YOOtheme leaves untranslated and never replaces its translation.
	 */
	private static $approximate_locales = [
		'zh_TW' => true,
		'zh_HK' => true,
		'zh_MO' => true
	];

	/**
	 * Base language code mapping (language subtag to plugin language codes)
	 * Used as fallback when exact locale is not found
	 */
	private static $base_lang_map = [
		'en' => 'en', 'zh' => 'zh', 'es' => 'es', 'fr' => 'fr',
		'pt' => 'pt', 'ru' => 'ru', 'ja' => 'ja', 'id' => 'id',
		'it' => 'it', 'nl' => 'nl', 'pl' => 'pl', 'vi' => 'vi',
		'th' => 'th', 'uk' => 'uk', 'cs' => 'cs', 'el' => 'el',
		'ro' => 'ro', 'hu' => 'hu', 'sv' => 'sv', 'da' => 'da',
		'fi' => 'fi', 'nb' => 'nb', 'nn' => 'nb', 'no' => 'nb',
		'he' => 'he', 'ms' => 'ms', 'bn' => 'bn', 'fa' => 'fa',
		'ta' => 'ta', 'te' => 'te', 'mr' => 'mr', 'sw' => 'sw',
		'tl' => 'tl', 'fil' => 'tl', 'tr' => 'tr', 'hi' => 'hi', 'ko' => 'ko',
		'ar' => 'ar', 'ary' => 'ar', 'arq' => 'ar', 'de' => 'de'
	];

	/**
	 * Cache for loaded translations (per-language)
	 */
	private static $translations_cache = [];

	/**
	 * Detect language from WordPress locale
	 *
	 * @return string Language code
	 */
	public static function detect_wp_language() {
		return self::detect_language_from_locale(get_locale());
	}

	/**
	 * Resolve requested language code to a supported concrete language
	 *
	 * @param string $lang Requested language code
	 * @param bool   $resolve_auto Whether to resolve "auto" using WordPress locale
	 * @return string
	 */
	public static function resolve_language_code($lang, $resolve_auto = false) {
		if (!is_string($lang) || $lang === '') {
			return 'en';
		}

		if ($lang === 'auto') {
			if ($resolve_auto) {
				$detected = self::detect_wp_language();
				return isset(self::$languages[$detected]) ? $detected : 'en';
			}

			return 'en';
		}

		return isset(self::$languages[$lang]) ? $lang : 'en';
	}

	/**
	 * Get locale map
	 *
	 * @return array
	 */
	public static function get_locale_map() {
		return self::$locale_map;
	}

	/**
	 * Get unique WordPress locale list supported by mappings.
	 *
	 * @return array
	 */
	public static function get_supported_wp_locales() {
		$locales = array_keys(self::$locale_map);
		$candidates = function_exists('get_available_languages') ? get_available_languages() : [];
		$candidates[] = get_locale();

		$locale_lookup = array_fill_keys($locales, true);
		foreach ($candidates as $candidate) {
			if (is_string($candidate) && $candidate !== '' && !isset($locale_lookup[$candidate])) {
				$locale_lookup[$candidate] = true;
				$locales[] = $candidate;
			}
		}

		sort($locales);
		return $locales;
	}

	/**
	 * Get human-readable label for a WordPress locale.
	 *
	 * @param string $locale Locale value.
	 * @return string
	 */
	public static function get_locale_label($locale) {
		$locale = is_string($locale) ? $locale : '';
		return sprintf('%s (%s)', $locale, self::get_auto_language_label($locale));
	}

	/**
	 * Describe what the "auto" preset resolves to for a locale.
	 *
	 * @param string $locale Locale value.
	 * @return string
	 */
	public static function get_auto_language_label($locale) {
		$lang_code = self::match_language_from_locale($locale);
		if ($lang_code === null) {
			return __('no preset, YOOtheme translation kept', 'cybokron-consent-manager-translations-yootheme');
		}

		return isset(self::$languages[$lang_code]) ? self::$languages[$lang_code] : strtoupper($lang_code);
	}

	/**
	 * Match a WordPress locale to a bundled preset.
	 *
	 * @param string $locale Locale value.
	 * @return string|null Language code, or null when no preset exists for the locale.
	 */
	public static function match_language_from_locale($locale) {
		if (!is_string($locale) || $locale === '') {
			return null;
		}

		$normalized = str_replace('-', '_', $locale);
		if (isset(self::$locale_map[$normalized])) {
			return self::$locale_map[$normalized];
		}

		// Compare the whole language subtag: "ido" is Ido, not Indonesian ("id").
		$parts = explode('_', $normalized);
		$base_lang = strtolower($parts[0]);
		return isset(self::$base_lang_map[$base_lang]) ? self::$base_lang_map[$base_lang] : null;
	}

	/**
	 * Resolve plugin language code from arbitrary locale.
	 *
	 * Falls back to English, which the admin screen uses as reference text. Use
	 * match_language_from_locale() to know whether a preset really exists.
	 *
	 * @param string $locale Locale value.
	 * @return string
	 */
	public static function detect_language_from_locale($locale) {
		$matched = self::match_language_from_locale($locale);
		return $matched === null ? 'en' : $matched;
	}

	/**
	 * Whether the preset matched for a locale is only an approximation.
	 *
	 * @param string $locale Locale value.
	 * @return bool
	 */
	public static function is_approximate_locale($locale) {
		return is_string($locale) && isset(self::$approximate_locales[str_replace('-', '_', $locale)]);
	}

	/**
	 * Get string keys with original text
	 *
	 * @return array
	 */
	public static function get_string_keys() {
		return self::$string_keys;
	}

	/**
	 * Get original English text by key
	 *
	 * @param string $key String key
	 * @return string|null
	 */
	public static function get_original($key) {
		return isset(self::$string_keys[$key]) ? self::$string_keys[$key] : null;
	}

	/**
	 * Get path to language JSON file
	 *
	 * @param string $lang Language code
	 * @return string
	 */
	private static function get_language_file_path($lang) {
		return CYBOCOMA_PLUGIN_DIR . 'languages/' . $lang . '.json';
	}

	/**
	 * Load translations from JSON file
	 *
	 * @param string $lang Language code
	 * @return array|null
	 */
	private static function load_language_file($lang) {
		if (!self::is_valid_language($lang)) {
			return null;
		}

		$file_path = self::get_language_file_path($lang);

		if (!file_exists($file_path)) {
			return null;
		}

		if (function_exists('wp_json_file_decode')) {
			$translations = wp_json_file_decode($file_path, ['associative' => true]);
			return is_array($translations) ? $translations : null;
		}

		// Fallback for WordPress < 5.9.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Fallback for WP < 5.9; reading local plugin file.
		$content = file_get_contents($file_path);
		if ($content === false) {
			return null;
		}

		$translations = json_decode($content, true);
		if (json_last_error() !== JSON_ERROR_NONE) {
			return null;
		}

		return $translations;
	}

	/**
	 * Get translations for a specific language (lazy loading)
	 *
	 * @param string $lang Language code
	 * @param bool   $resolve_auto Whether to resolve "auto" using WordPress locale
	 * @return array
	 */
	public static function get_translations($lang = 'en', $resolve_auto = false) {
		$lang = self::resolve_language_code($lang, $resolve_auto);
		
		// Return from cache if available
		if (isset(self::$translations_cache[$lang])) {
			return self::$translations_cache[$lang];
		}
		
		// Load from JSON file
		$translations = self::load_language_file($lang);
		
		// Fallback to English if loading failed
		if ($translations === null) {
			if ($lang !== 'en') {
				$translations = self::load_language_file('en');
			}
			
			// Ultimate fallback to string_keys (original English)
			if ($translations === null) {
				$translations = self::$string_keys;
			}
		}
		
		// Cache the loaded translations
		self::$translations_cache[$lang] = $translations;
		
		return $translations;
	}

	/**
	 * Get all translations for all languages
	 * Note: This loads all JSON files - use sparingly (mainly for admin export)
	 *
	 * @return array
	 */
	public static function get_all_translations() {
		$all_translations = [];
		
		foreach (array_keys(self::$languages) as $code) {
			if ($code === 'auto') {
				continue;
			}
			
			$all_translations[$code] = self::get_translations($code);
		}
		
		return $all_translations;
	}

	/**
	 * Clear translations cache
	 *
	 * @return void
	 */
	public static function clear_cache() {
		self::$translations_cache = [];
	}

	/**
	 * Get string groups for admin UI organization
	 *
	 * @return array
	 */
	public static function get_string_groups() {
		return [
			'banner' => [
				'label' => __('Banner', 'cybokron-consent-manager-translations-yootheme'),
				'keys' => ['banner_text', 'banner_link', 'button_accept', 'button_reject', 'button_settings']
			],
			'modal' => [
				'label' => __('Modal', 'cybokron-consent-manager-translations-yootheme'),
				'keys' => ['modal_title', 'modal_content', 'modal_content_link']
			],
			'categories' => [
				'label' => __('Categories', 'cybokron-consent-manager-translations-yootheme'),
				'keys' => [
					'functional_title', 'functional_content',
					'preferences_title', 'preferences_content',
					'statistics_title', 'statistics_content',
					'marketing_title', 'marketing_content'
				]
			],
			'buttons' => [
				'label' => __('Buttons', 'cybokron-consent-manager-translations-yootheme'),
				'keys' => ['show_services', 'hide_services', 'modal_accept', 'modal_reject', 'modal_save']
			],
			'services' => [
				'label' => __('Services', 'cybokron-consent-manager-translations-yootheme'),
				'keys' => [
					'service_text_openstreetmap',
					'service_text_google_maps',
					'service_text_vimeo',
					'service_text_youtube'
				]
			]
		];
	}

	/**
	 * Get human-readable label for a string key
	 *
	 * @param string $key String key
	 * @return string
	 */
	public static function get_key_label($key) {
		$labels = [
			'banner_text' => __('Banner Text', 'cybokron-consent-manager-translations-yootheme'),
			'banner_link' => __('Privacy Policy Link', 'cybokron-consent-manager-translations-yootheme'),
			'button_accept' => __('Accept Button', 'cybokron-consent-manager-translations-yootheme'),
			'button_reject' => __('Reject Button', 'cybokron-consent-manager-translations-yootheme'),
			'button_settings' => __('Settings Button', 'cybokron-consent-manager-translations-yootheme'),
			'modal_title' => __('Modal Title', 'cybokron-consent-manager-translations-yootheme'),
			'modal_content' => __('Modal Content', 'cybokron-consent-manager-translations-yootheme'),
			'modal_content_link' => __('Modal Privacy Link', 'cybokron-consent-manager-translations-yootheme'),
			'functional_title' => __('Functional Title', 'cybokron-consent-manager-translations-yootheme'),
			'preferences_title' => __('Preferences Title', 'cybokron-consent-manager-translations-yootheme'),
			'statistics_title' => __('Statistics Title', 'cybokron-consent-manager-translations-yootheme'),
			'marketing_title' => __('Marketing Title', 'cybokron-consent-manager-translations-yootheme'),
			'functional_content' => __('Functional Description', 'cybokron-consent-manager-translations-yootheme'),
			'preferences_content' => __('Preferences Description', 'cybokron-consent-manager-translations-yootheme'),
			'statistics_content' => __('Statistics Description', 'cybokron-consent-manager-translations-yootheme'),
			'marketing_content' => __('Marketing Description', 'cybokron-consent-manager-translations-yootheme'),
			'show_services' => __('Show Services', 'cybokron-consent-manager-translations-yootheme'),
			'hide_services' => __('Hide Services', 'cybokron-consent-manager-translations-yootheme'),
			'modal_accept' => __('Accept All Button', 'cybokron-consent-manager-translations-yootheme'),
			'modal_reject' => __('Reject All Button', 'cybokron-consent-manager-translations-yootheme'),
			'modal_save' => __('Save Button', 'cybokron-consent-manager-translations-yootheme'),
			'service_text_openstreetmap' => __('OpenStreetMap Service Text', 'cybokron-consent-manager-translations-yootheme'),
			'service_text_google_maps' => __('Google Maps Service Text', 'cybokron-consent-manager-translations-yootheme'),
			'service_text_vimeo' => __('Vimeo Service Text', 'cybokron-consent-manager-translations-yootheme'),
			'service_text_youtube' => __('YouTube Service Text', 'cybokron-consent-manager-translations-yootheme')
		];

		return isset($labels[$key]) ? $labels[$key] : $key;
	}

	/**
	 * Check if a string key contains HTML placeholder
	 *
	 * @param string $key String key
	 * @return bool
	 */
	public static function has_placeholder($key) {
		static $placeholders = ['banner_link' => true, 'modal_content_link' => true];
		return isset($placeholders[$key]);
	}

	/**
	 * Get the HTML allow-list for consent strings.
	 *
	 * @return array
	 */
	public static function get_allowed_html() {
		return self::$allowed_html;
	}

	/**
	 * Check that a privacy link string is safe to use as a sprintf() format.
	 *
	 * YOOtheme calls sprintf($text, $url), so the text must hold exactly one %s or
	 * %1$s. A literal percent sign has to be written as %%. Anything else throws a
	 * ValueError or ArgumentCountError on PHP 8.
	 *
	 * @param string $value String value.
	 * @return bool
	 */
	public static function is_valid_link_format($value) {
		if (!is_string($value)) {
			return false;
		}

		$without_literals = str_replace('%%', '', $value);
		$without_url = preg_replace('/%(?:1\$)?s/', '', $without_literals, -1, $count);

		return $count === 1 && is_string($without_url) && strpos($without_url, '%') === false;
	}

	/**
	 * Check whether a value hides HTML tags behind character references.
	 *
	 * Such text passes wp_kses() because it holds no real tags, yet it turns back
	 * into markup as soon as a browser or script decodes it.
	 *
	 * @param string $value String value.
	 * @return bool
	 */
	public static function has_encoded_html($value) {
		$value = (string) $value;
		$tag_pattern = '~<[a-z/!?]~i';
		$plain_tags = preg_match_all($tag_pattern, $value);

		// Decode repeatedly so nested encodings such as &amp;lt; are caught as well.
		for ($i = 0; $i < 5; $i++) {
			$decoded = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
			if ($decoded === $value) {
				return false;
			}

			if (preg_match_all($tag_pattern, $decoded) > $plain_tags) {
				return true;
			}

			$value = $decoded;
		}

		// Nothing legitimate is encoded this deeply.
		return true;
	}

	/**
	 * Check whether a value exceeds the accepted length.
	 *
	 * @param string $value String value.
	 * @return bool
	 */
	public static function is_too_long($value) {
		$length = function_exists('mb_strlen') ? mb_strlen((string) $value, 'UTF-8') : strlen((string) $value);
		return $length > self::MAX_STRING_LENGTH;
	}
}
