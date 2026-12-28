<?php
// phpcs:ignoreFile -- Development-only CLI assertions.
require_once __DIR__ . '/bootstrap.php';

$translator = CYBOCOMA_Translator::get_instance();
$link = 'Read our <a href="%s">Privacy Policy</a>.';

/** Store options for a locale, switch to it and drop runtime caches. */
function use_settings($locale, $options) {
	Test_State::$locale = $locale;
	Test_State::$options = [CYBOCOMA_Options::get_option_name($locale) => $options];
	CYBOCOMA_Translator::get_instance()->clear_cache();
}

function translate($original, $translated = null) {
	return apply_filters('gettext', $translated === null ? $original : $translated, $original, 'yootheme');
}

// SEC-07: only locales with a preset are translated in auto mode.
$auto = ['enabled' => true, 'language' => 'auto', 'custom_strings' => []];
use_settings('tr_TR', $auto);
check_same('supported locale uses the preset', 'Kabul Et', translate('Accept', 'YOO'));

foreach (['ca' => 'Acceptar', 'be_BY' => 'Прыняць', 'ido' => 'Aceptar'] as $locale => $yootheme) {
	use_settings($locale, $auto);
	check_same("$locale keeps the YOOtheme translation", $yootheme, translate('Accept', $yootheme));
}

use_settings('ca', ['custom_strings' => ['button_accept' => 'Accepto']] + $auto);
check_same('custom text applies without a preset', 'Accepto', translate('Accept', 'Acceptar'));
check_same('other texts keep the YOOtheme translation', 'Rebutjar', translate('Reject', 'Rebutjar'));

use_settings('ca', ['language' => 'en'] + $auto);
check_same('an explicitly selected preset applies', 'Accept', translate('Accept', 'Acceptar'));

use_settings('zh_TW', $auto);
check_same('approximate preset fills gaps', '接受', translate('Accept'));
check_same('approximate preset never replaces a translation', '同意', translate('Accept', '同意'));

// SEC-02: nothing the filter returns may break sprintf().
foreach (['100% private: <a href="%s">Policy</a>', '<a href="%s">Policy</a> (%s)', 'No link'] as $broken) {
	use_settings('en_US', ['custom_strings' => ['banner_link' => $broken]] + $auto);
	$result = translate($link, 'YOO %s');
	check_same("'$broken' falls back to the preset", $link, $result);
	check('fallback works with sprintf()', strpos(sprintf($result, 'https://example.test/'), 'https://example.test/') !== false);
}

use_settings('ca', ['custom_strings' => ['banner_link' => '50% <a href="%s">Avís</a>']] + $auto);
check_same('without a preset it falls back to YOOtheme', 'Llegiu %s', translate($link, 'Llegiu %s'));

use_settings('en_US', ['custom_strings' => ['banner_link' => '100%% private: <a href="%1$s">Policy</a>', 'banner_text' => '100% private']] + $auto);
check_same('escaped percent sign', '100% private: <a href="URL">Policy</a>', sprintf(translate($link), 'URL'));
check_same('a percent sign in plain texts is fine', '100% private', translate(CYBOCOMA_Strings::get_original('banner_text')));

// Third-party changes go through the same guard.
use_settings('en_US', $auto);
Test_State::$filters['cybocoma_translations'] = [[static function ($strings) {
	$strings['banner_link'] = '% broken';
	unset($strings['button_reject']);
	return $strings;
}, 1]];
check_same('invalid filter result falls back to the preset', $link, translate($link));
check_same('a removed key keeps the YOOtheme translation', 'YOO', translate('Reject', 'YOO'));
unset(Test_State::$filters['cybocoma_translations']);

// SEC-24: the locale can change within a request.
Test_State::$options = [
	CYBOCOMA_Options::get_option_name('tr_TR') => $auto,
	CYBOCOMA_Options::get_option_name('de_DE') => ['enabled' => false] + $auto,
];
$translator->clear_cache();
Test_State::$locale = 'tr_TR';
check_same('first locale', 'Kabul Et', translate('Accept'));
Test_State::$locale = 'fr_FR';
check_same('second locale', 'Accepter', translate('Accept'));
Test_State::$locale = 'de_DE';
check_same('disabled locale', 'YOO', translate('Accept', 'YOO'));

check_same('other text domains are untouched', 'x', apply_filters('gettext', 'x', 'Accept', 'default'));

finish_tests();
