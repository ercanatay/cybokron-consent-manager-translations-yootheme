<?php
// phpcs:ignoreFile -- Development-only CLI assertions.
require_once __DIR__ . '/bootstrap.php';

check_same('strip v prefix', '1.2.3', CYBOCOMA_Updater::normalize_tag_version('v1.2.3'));
check_same('reject other tags', '', CYBOCOMA_Updater::normalize_tag_version('release-1.2.3'));

function metadata($list = null, $version = null) {
	$transient = (object) ['last_checked' => 1700000000, 'response' => [], 'no_update' => []];
	if ($list !== null) {
		$transient->$list = [CYBOCOMA_PLUGIN_BASENAME => (object) ['new_version' => $version]];
	}
	return $transient;
}

// SEC-09: no data is not "up to date".
foreach ([
	'no transient' => [false, 'unknown', '', ''],
	'empty object' => [(object) [], 'unknown', '', ''],
	'plugin not listed' => [metadata(), 'unknown', '', '2023-11-14T22:13:20+00:00'],
	'response' => [metadata('response', '9.9.9'), 'update_available', '9.9.9', '2023-11-14T22:13:20+00:00'],
	'no_update' => [metadata('no_update', CYBOCOMA_VERSION), 'up_to_date', CYBOCOMA_VERSION, '2023-11-14T22:13:20+00:00'],
] as $label => list($transient, $status, $version, $checked_at)) {
	set_site_transient('update_plugins', $transient);
	$payload = CYBOCOMA_Updater::check_for_updates(false);
	check_same("$label: status", $status, $payload['status']);
	check_same("$label: version", $version, $payload['latestVersion']);
	check_same("$label: last check", $checked_at, $payload['lastCheckedAt']);
	check_same("$label: update flag", $status === 'update_available', $payload['updateAvailable']);
}

// Manual check: cached data is dropped, failures are shown, repeated clicks are limited.
$requests = 0;
$online = true;
Test_State::$update_plugins = static function () use (&$requests, &$online) {
	if (get_site_transient('update_plugins') === false) {
		$requests++;
		set_site_transient('update_plugins', $online ? metadata('response', '9.9.9') : (object) ['last_checked' => 1700000000]);
	}
};
set_site_transient('update_plugins', metadata('no_update', CYBOCOMA_VERSION));
check_same('manual check requests new data', 'update_available', CYBOCOMA_Updater::manual_check()['status']);
CYBOCOMA_Updater::manual_check();
check_same('second click within a minute', 1, $requests);
Test_State::$transients = [];
$online = false;
$payload = CYBOCOMA_Updater::manual_check();
check_same('failed request', 'error', $payload['status']);
check('failed request has a message', $payload['lastError'] !== '');

// State of another plugin version is dropped.
Test_State::$options[CYBOCOMA_Updater::STATE_OPTION] = ['status' => 'up_to_date', 'latest_version' => '1.0.0'];
check_same('state after a plugin update', 'idle', CYBOCOMA_Updater::get_state()['status']);

// SEC-16: a lost event comes back when the updater boots in the admin.
Test_State::$events = [];
Test_State::$is_admin = true;
CYBOCOMA_Updater::boot();
check('event is restored', wp_next_scheduled(CYBOCOMA_Updater::CRON_HOOK) !== false);
CYBOCOMA_Updater::update_settings(['enabled' => false]);
check_same('disabled checks clear the event', false, wp_next_scheduled(CYBOCOMA_Updater::CRON_HOOK));

finish_tests();
