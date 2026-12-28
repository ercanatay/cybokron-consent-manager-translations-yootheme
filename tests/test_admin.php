<?php
// phpcs:ignoreFile -- Development-only CLI assertions.
require_once __DIR__ . '/bootstrap.php';

class Admin_Double extends CYBOCOMA_Admin {
	public $headers_sent = false;
	public $headers = [];
	public $sent = 0;

	public function __construct() {}

	protected function is_uploaded_file($path) {
		return is_file($path);
	}
}

$admin = new Admin_Double();

/** Call an AJAX handler with valid credentials; $_POST is slashed as WordPress does. */
function ajax($action, $post = [], $credentials = true) {
	global $admin;
	$_POST = wp_slash($post + ($credentials ? ['nonce' => 'valid-cybocoma_admin_nonce'] : []) + ['settings_locale' => 'en_US']);
	try {
		$admin->{'ajax_' . $action}();
	} catch (Test_Json_Response $response) {
		return $response;
	}
	throw new LogicException("$action sent no response");
}

function import($content, $name = 'export.json', $post = [], $file = []) {
	$path = tempnam(sys_get_temp_dir(), 'cybocoma');
	file_put_contents($path, is_string($content) ? $content : json_encode($content));
	$_FILES['import_file'] = $file + ['name' => $name, 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => filesize($path)];
	$response = ajax('import_settings', $post);
	unlink($path);
	return $response;
}

function custom_strings($locale = 'en_US') {
	return CYBOCOMA_Options::get_options($locale)['custom_strings'];
}

// SEC-20: every endpoint needs a nonce and the capability.
$source = file_get_contents(CYBOCOMA_PLUGIN_DIR . 'includes/class-admin.php');
preg_match_all("/'wp_ajax_cybocoma_(\w+)'/", $source, $matches);
check_same('number of endpoints', 12, count($matches[1]));
foreach ($matches[1] as $action) {
	check_same("$action without nonce", 403, ajax($action, [], false)->status);
	Test_State::$can_manage = false;
	check_same("$action without capability", 403, ajax($action)->status);
	Test_State::$can_manage = true;
}

// SEC-01, SEC-02: unsafe strings are not stored.
$link = 'Read <a href="%s">it</a>';
foreach ([
	['banner_link' => '100% private: ' . $link],
	['modal_content_link' => $link . ' %s'],
	['banner_link' => 'no placeholder'],
	['button_accept' => '&lt;img src=x onerror=alert(1)&gt;'],
	['banner_text' => str_repeat('a', 5001)],
] as $strings) {
	$label = substr(json_encode($strings), 0, 60);
	check("save rejects $label", !ajax('save_settings', ['language' => 'en', 'enabled' => '1', 'strings' => $strings])->success);
	check_same('nothing was stored', [], custom_strings());
	check_same("QA reports $label", 'error', ajax('quality_check', ['language' => 'en', 'strings' => $strings])->data['quality']['status']);
}
check_same('QA accepts presets', 'ok', ajax('quality_check', ['language' => 'en'])->data['quality']['status']);

// SEC-22: backslashes survive.
$response = ajax('save_settings', ['language' => 'en', 'enabled' => '1', 'strings' => ['button_accept' => 'a\\b "c"', 'banner_link' => '100%% ' . $link]]);
check('save accepts safe strings', $response->success);
check_same('stored strings', ['banner_link' => '100%% ' . $link, 'button_accept' => 'a\\b "c"'], custom_strings());

// SEC-05: export, reset, import.
$expected = CYBOCOMA_Options::get_options('en_US');
$export = json_encode(ajax('export_settings')->data['data']);
check('reset', ajax('reset_settings')->success);
check_same('reset cleared the strings', [], custom_strings());
$response = import($export);
check('import accepts an export: ' . json_encode($response->data['message'] ?? ''), $response->success);
$actual = CYBOCOMA_Options::get_options('en_US');
unset($expected['updated_at'], $actual['updated_at']);
check_same('import restores the export', $expected, $actual);

$valid = ['enabled' => true, 'language' => 'tr', 'custom_strings' => ['button_accept' => 'Olur']];
$rejected = [
	'php file' => ['{}', 'export.php', 'Invalid file type'],
	'double extension' => [json_encode($valid), 'export.json.php', 'Invalid file type'],
	'no JSON' => ['<?php echo 1;', 'export.json', 'Invalid JSON'],
	'empty file' => ['', 'export.json', 'Invalid JSON'],
	'too deep' => [str_repeat('[', 20) . str_repeat(']', 20), 'export.json', 'Invalid JSON'],
	'too large' => [json_encode($valid + ['pad' => str_repeat('a', 151 * 1024)]), 'export.json', 'too large'],
	'empty object' => ['{}', 'export.json', 'not a valid settings export'],
	'empty list' => ['[]', 'export.json', 'not a valid settings export'],
	'foreign JSON' => ['{"name":"x","version":"1.0"}', 'export.json', 'not a valid settings export'],
	'options is no object' => ['{"options":"x"}', 'export.json', 'not a valid settings export'],
	'by_locale is no object' => ['{"by_locale":"x","options":[]}', 'export.json', 'not a valid settings export'],
	'unknown language' => [json_encode(['language' => 'xx'] + $valid), 'export.json', 'not a valid settings export'],
	'invalid boolean' => [json_encode(['enabled' => 'maybe'] + $valid), 'export.json', 'not a valid settings export'],
	'nested string value' => [json_encode(['custom_strings' => ['button_accept' => ['x']]] + $valid), 'export.json', 'not a valid settings export'],
	'broken placeholder' => [json_encode(['custom_strings' => ['banner_link' => '5% %s']] + $valid), 'export.json', 'percent sign'],
	'encoded HTML' => [json_encode(['custom_strings' => ['button_accept' => '&lt;img src=x onerror=alert(1)&gt;']] + $valid), 'export.json', 'encoded HTML'],
];
foreach ($rejected as $label => list($content, $name, $message)) {
	$response = import($content, $name);
	check("import rejects $label", !$response->success);
	check("message for $label: " . ($response->data['message'] ?? ''), strpos($response->data['message'] ?? '', $message) !== false);
}
check('a wrong reported size does not help', !import(str_repeat(' ', 151 * 1024) . json_encode($valid), 'export.json', [], ['size' => 10])->success);
check('upload limit of PHP', strpos(import($valid, 'export.json', [], ['error' => UPLOAD_ERR_INI_SIZE])->data['message'], 'too large') !== false);
check('several files', !import($valid, 'export.json', [], ['name' => ['a.json'], 'tmp_name' => ['x'], 'error' => [0], 'size' => [1]])->success);
$_FILES = [];
check('missing file', !ajax('import_settings')->success);
check_same('rejected imports change nothing', $expected['custom_strings'], custom_strings());

// SEC-12: booleans, unknown keys and locales.
check('bare settings from old exports', import(['enabled' => 'false', 'custom_strings' => ['button_accept' => 'Olur', 'unknown' => 'x']] + $valid)->success);
check_same('"false" is false', false, CYBOCOMA_Options::get_options('en_US')['enabled']);
check_same('unknown keys are dropped', ['button_accept' => 'Olur'], custom_strings());

$other = ['version' => '1.5.2', 'scope_locale' => 'tr_TR', 'options' => ['custom_strings' => ['button_accept' => 'Tamam']] + $valid, 'by_locale' => []];
$response = import($other);
check_same('another locale needs confirmation', 'locale_mismatch', $response->data['code'] ?? null);
check_same('nothing changed yet', ['button_accept' => 'Olur'], custom_strings());
check('confirmed import', import($other, 'export.json', ['confirm_locale' => '1'])->success);
check_same('confirmed import is stored', ['button_accept' => 'Tamam'], custom_strings());
$other['by_locale'] = ['EN-US' => ['custom_strings' => ['button_accept' => 'Mine']] + $valid];
check('by_locale entry of the scope is preferred', import($other)->success && custom_strings() === ['button_accept' => 'Mine']);

// Invalid data stored by earlier versions is not spread by restore or copy.
Test_State::$options[CYBOCOMA_Options::get_option_name('tr_TR')] = ['custom_strings' => ['banner_link' => '5% %s']] + $valid;
check('copy rejects unsafe strings', !ajax('copy_locale', ['source_locale' => 'tr_TR'])->success);
CYBOCOMA_Options::append_snapshot(['custom_strings' => ['banner_link' => '5% %s']] + $valid, 'en_US', 'old');
$old = CYBOCOMA_Options::get_snapshots('en_US')[0];
check('restore rejects unsafe strings', !ajax('restore_snapshot', ['snapshot_id' => $old['id']])->success);
check_same('strings are unchanged', ['button_accept' => 'Mine'], custom_strings());

// SEC-11
check_same('overlong locale', 400, ajax('load_scope', ['settings_locale' => 'en_' . str_repeat('a', 250)])->status);
Test_State::$write_fails = true;
check_same('failed write', 500, ajax('reset_settings')->status);
Test_State::$write_fails = false;

finish_tests();
