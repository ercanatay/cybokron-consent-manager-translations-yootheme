<?php
// phpcs:ignoreFile -- Development-only CLI assertions.
require_once __DIR__ . '/bootstrap.php';

// All strings are reachable through the admin tabs (SEC-06).
$keys = array_keys(CYBOCOMA_Strings::get_string_keys());
$groups = CYBOCOMA_Strings::get_string_groups();
$grouped = array_merge(...array_values(array_column($groups, 'keys')));
check_same('number of strings', 25, count($keys));
check_same('tab groups', ['banner', 'modal', 'categories', 'buttons', 'services'], array_keys($groups));
sort($keys);
sort($grouped);
check_same('every string is in exactly one group', $keys, $grouped);

// Language files are complete and safe to pass to sprintf() (SEC-02).
$languages = array_diff(array_keys(CYBOCOMA_Strings::get_languages()), ['auto']);
$files = array_map(static function ($path) {
	return basename($path, '.json');
}, glob(CYBOCOMA_PLUGIN_DIR . 'languages/*.json'));
sort($languages);
sort($files);
check_same('36 presets', 36, count($languages));
check_same('one file per preset', $languages, $files);

foreach ($files as $code) {
	$strings = json_decode(file_get_contents(CYBOCOMA_PLUGIN_DIR . "languages/$code.json"), true);
	check("$code.json is valid JSON", is_array($strings));
	$file_keys = array_keys((array) $strings);
	sort($file_keys);
	check_same("$code.json keys", $keys, $file_keys);

	foreach ((array) $strings as $key => $value) {
		check("$code.json $key is text", is_string($value) && trim($value) !== '');
		check("$code.json $key has no encoded HTML", !CYBOCOMA_Strings::has_encoded_html($value));
		if (CYBOCOMA_Strings::has_placeholder($key)) {
			check("$code.json $key format", CYBOCOMA_Strings::is_valid_link_format($value));
			check("$code.json $key sprintf", strpos(sprintf($value, 'https://example.test/p'), 'https://example.test/p') !== false);
		}
	}
}

// Link format: valid exactly when YOOtheme's sprintf($text, $url) is safe (SEC-02).
$formats = [
	'Read <a href="%s">it</a>' => true,
	'Read <a href="%1$s">it</a>' => true,
	'100%% private: <a href="%s">it</a>' => true,
	'%%%s' => true,
	'100% private: <a href="%s">it</a>' => false,
	'%s %s' => false,
	'%s %1$s' => false,
	'%d %s' => false,
	'%2$s' => false,
	'%%s' => false,
	'%s 100%' => false,
	'no placeholder' => false,
	'' => false,
];
foreach ($formats as $format => $expected) {
	check_same("is_valid_link_format('$format')", $expected, CYBOCOMA_Strings::is_valid_link_format($format));
	if ($expected) {
		check("sprintf('$format')", strpos(sprintf($format, 'URL'), 'URL') !== false);
	}
}

// Encoded markup (SEC-01).
$encoded = [
	'&lt;img src=x onerror=alert(1)&gt;' => true,
	'&amp;lt;img src=x&amp;gt;' => true,
	'&#60;img src=x&#62;' => true,
	'&#x3C;script&#x3E;' => true,
	'Read <a href="%s">it</a>' => false,
	'Terms &amp; conditions' => false,
	'5 &lt; 6 &amp; 7 &gt; 2' => false,
	'plain' => false,
];
foreach ($encoded as $value => $expected) {
	check_same("has_encoded_html('$value')", $expected, CYBOCOMA_Strings::has_encoded_html($value));
}

// Locale matching (SEC-07).
$locales = [
	'tr_TR' => 'tr', 'en-US' => 'en', 'en_NZ' => 'en', 'de_CH_informal' => 'de', 'es_PE' => 'es',
	'fil' => 'tl', 'fil_PH' => 'tl', 'nn_NO' => 'nb', 'ary' => 'ar', 'zh_TW' => 'zh',
	'ca' => null, 'be_BY' => null, 'bel' => null, 'sk_SK' => null, 'hr' => null, 'bg_BG' => null, 'lt_LT' => null,
	'ido' => null, 'roh' => null, 'tah' => null, 'arg' => null, 'xx_YY' => null, '' => null,
];
foreach ($locales as $locale => $expected) {
	check_same("match_language_from_locale('$locale')", $expected, CYBOCOMA_Strings::match_language_from_locale($locale));
}
check_same('admin reference language for unmatched locales', 'en', CYBOCOMA_Strings::detect_language_from_locale('ca'));
check('unmatched locales are labelled', strpos(CYBOCOMA_Strings::get_locale_label('ca'), 'English') === false);

foreach (CYBOCOMA_Strings::get_languages() as $code => $name) {
	$is_rtl = preg_match('/[\x{0590}-\x{08FF}]/u', $name) === 1;
	check_same("direction of $code", $is_rtl, CYBOCOMA_Strings::is_rtl_language($code));
}

finish_tests();
