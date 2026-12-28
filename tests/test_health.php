<?php
// phpcs:ignoreFile -- Development-only CLI assertions.
require_once __DIR__ . '/bootstrap.php';

CYBOCOMA_Health::record_unmatched('Random unrelated text');
CYBOCOMA_Health::record_unmatched('Save');
CYBOCOMA_Health::record_unmatched('Settings');
check_same('generic words are ignored', [], CYBOCOMA_Health::get_report()['unmatched_strings']);
Test_State::$is_admin = true;
CYBOCOMA_Health::record_unmatched('Cookie banner');
check_same('admin labels are ignored', [], CYBOCOMA_Health::get_report()['unmatched_strings']);
Test_State::$is_admin = false;

CYBOCOMA_Health::record_match();
CYBOCOMA_Health::record_unmatched('We use cookies differently.');
$summary = CYBOCOMA_Health::build_summary(true);
check_same('status', 'warning', $summary['status']);
check('the text is listed', strpos(implode("\n", $summary['issues']), 'We use cookies differently.') !== false);
check_same('report is stored', '5.0.17', Test_State::$options[CYBOCOMA_Health::OPTION_NAME]['theme_version']);

// SEC-17: a theme update starts a new report.
Test_State::$theme_version = '5.0.60';
$summary = CYBOCOMA_Health::build_summary(true);
check_same('issues after a theme update', [], $summary['issues']);
check_same('stored report after a theme update', [], Test_State::$options[CYBOCOMA_Health::OPTION_NAME]['unmatched_strings']);

CYBOCOMA_Health::record_match();
CYBOCOMA_Health::persist();
check_same('first match after a reset is stored at once', 1, Test_State::$options[CYBOCOMA_Health::OPTION_NAME]['matched_count']);
CYBOCOMA_Health::record_match();
CYBOCOMA_Health::persist();
check_same('later matches wait for the interval', 1, Test_State::$options[CYBOCOMA_Health::OPTION_NAME]['matched_count']);

// SEC-17: the manual check compares the theme files.
$dir = sys_get_temp_dir() . '/cybocoma-theme-' . getmypid();
check_same('missing files', null, CYBOCOMA_Health::find_missing_source_strings($dir));
$source = '';
foreach (CYBOCOMA_Strings::get_string_keys() as $original) {
	$source .= "__('$original', 'yootheme');\n";
}
foreach (CYBOCOMA_Health::CONSENT_FILES as $file) {
	mkdir(dirname("$dir/$file"), 0777, true);
	file_put_contents("$dir/$file", $source);
}
check_same('all texts found', [], CYBOCOMA_Health::find_missing_source_strings($dir));
foreach (CYBOCOMA_Health::CONSENT_FILES as $file) {
	file_put_contents("$dir/$file", str_replace("'Save'", "'Save choices'", $source));
}
check_same('changed text', ['modal_save'], CYBOCOMA_Health::find_missing_source_strings($dir));
Test_State::$theme_dir = $dir;
check('changed text is reported', strpos(implode("\n", CYBOCOMA_Health::build_summary(true, true)['issues']), 'Save Button') !== false);
foreach (CYBOCOMA_Health::CONSENT_FILES as $file) {
	unlink("$dir/$file");
	for ($parent = dirname("$dir/$file"); strlen($parent) >= strlen($dir) && @rmdir($parent); $parent = dirname($parent));
}

finish_tests();
