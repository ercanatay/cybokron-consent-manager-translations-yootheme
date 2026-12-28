<?php
// phpcs:ignoreFile -- Development-only CLI assertions.
require_once __DIR__ . '/bootstrap.php';

$stored = CYBOCOMA_Options::update_options([
	'enabled' => false,
	'language' => 'tr',
	'custom_strings' => ['banner_text' => 'Custom', 'unknown_key' => 'ignored'],
], 'tr_TR');
check_same('known strings only', ['banner_text' => 'Custom'], $stored['custom_strings']);
check_same('disabled state is stored', false, CYBOCOMA_Options::get_options('tr_TR')['enabled']);

$first_id = CYBOCOMA_Options::get_snapshots('tr_TR')[0]['id'];
CYBOCOMA_Options::update_options(['language' => 'en'], 'tr_TR');
check_same('restore', 'tr', CYBOCOMA_Options::restore_snapshot($first_id, 'tr_TR')['language']);
check_same('restore of an unknown snapshot', null, CYBOCOMA_Options::restore_snapshot('nope', 'tr_TR'));

$count = count(CYBOCOMA_Options::get_snapshots('tr_TR'));
CYBOCOMA_Options::update_options(CYBOCOMA_Options::get_options('tr_TR'), 'tr_TR');
check_same('identical snapshots are not repeated', $count, count(CYBOCOMA_Options::get_snapshots('tr_TR')));

// SEC-13: the state before the first change can be restored.
Test_State::$options = [CYBOCOMA_OPTION_NAME => ['language' => 'en', 'custom_strings' => ['button_accept' => 'LEGACY']]];
CYBOCOMA_Options::update_options(CYBOCOMA_Options::get_default_options(), 'en_US', 'reset_default');
$snapshots = CYBOCOMA_Options::get_snapshots('en_US');
check_same('snapshot labels', ['reset_default', 'before_change'], array_column($snapshots, 'label'));
$restored = CYBOCOMA_Options::restore_snapshot(end($snapshots)['id'], 'en_US');
check_same('previous text is back', 'LEGACY', $restored['custom_strings']['button_accept'] ?? null);

Test_State::$options = [];
CYBOCOMA_Options::update_options(CYBOCOMA_Options::get_default_options(), 'en_US', 'activation');
check_same('no previous state, no extra snapshot', ['activation'], array_column(CYBOCOMA_Options::get_snapshots('en_US'), 'label'));

// SEC-11: locale format and failed writes.
foreach (['en_US' => true, 'de_DE_formal' => true, 'pt-BR' => true, 'ckb' => true, '' => false, 'x' => false, "tr_TR\n" => false, 'en_US/../x' => false, 'en_' . str_repeat('a', 250) => false] as $locale => $expected) {
	check_same('is_valid_locale(' . substr($locale, 0, 20) . ')', $expected, CYBOCOMA_Options::is_valid_locale($locale));
}
Test_State::$locale = 'art_xemoji_longer_than_the_limit';
check('the site locale is always valid', CYBOCOMA_Options::is_valid_locale(Test_State::$locale));

Test_State::$write_fails = true;
check_same('a failed write is reported', null, CYBOCOMA_Options::update_options(['language' => 'fr'], 'fr_FR'));

// Snapshot labels are stored as keys and shown as text.
check_same('known snapshot title', 'Manual save', CYBOCOMA_Options::get_snapshot_title('manual_save'));
check_same('unknown snapshot title', 'Old label', CYBOCOMA_Options::get_snapshot_title('old_label'));

finish_tests();
