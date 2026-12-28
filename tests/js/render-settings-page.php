<?php
// phpcs:ignoreFile -- Development-only helper of admin-script.test.js.
/**
 * Print the real settings page for the custom strings given as JSON argument.
 */
require_once dirname(__DIR__) . '/bootstrap.php';

Test_State::$options[CYBOCOMA_Options::get_option_name('en_US')] = [
	'enabled' => true,
	'language' => 'en',
	'custom_strings' => json_decode($argv[1] ?? '[]', true),
];

include CYBOCOMA_PLUGIN_DIR . 'admin/views/settings-page.php';
