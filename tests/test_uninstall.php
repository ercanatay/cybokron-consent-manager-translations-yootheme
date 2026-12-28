<?php
// phpcs:ignoreFile -- Development-only CLI assertions.
require_once __DIR__ . '/bootstrap.php';

// SEC-14: a network with more sites than get_sites() returns by default.
define('WP_UNINSTALL_PLUGIN', CYBOCOMA_PLUGIN_BASENAME);
$cleaned = [];
$current = 1;

function is_multisite() { return true; }
function get_sites($args) { return array_slice(range(1, 201), $args['offset'] ?? 0, $args['number'] ?? 100); }
function switch_to_blog($id) { $GLOBALS['current'] = $id; }
function restore_current_blog() { $GLOBALS['current'] = 1; }
function wp_unschedule_hook($hook) { $GLOBALS['cleaned'][$GLOBALS['current']] = true; }

Test_State::$options = array_fill_keys([
	'cybocoma_consent_translations', 'cybocoma_consent_translations__en_us', 'cybocoma_consent_translations_snapshots__en_us',
	'cybocoma_health_report', 'cybocoma_updater_settings', 'cybocoma_updater_state', 'yt_consent_translations', 'unrelated',
], 'x');
require CYBOCOMA_PLUGIN_DIR . 'uninstall.php';

check_same('all sites are cleaned', 201, count($cleaned));
check_same('only foreign options are left', ['unrelated'], array_keys(Test_State::$options));

finish_tests();
