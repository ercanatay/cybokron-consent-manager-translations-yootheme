<?php
// phpcs:ignoreFile -- Development-only WordPress stubs and assertions.
/**
 * Lightweight WordPress stubs, so the tests need nothing but PHP.
 *
 * Set CYBOCOMA_TEST_PLUGIN_DIR to run the tests against another copy of the plugin.
 */

if (PHP_SAPI !== 'cli') {
	exit;
}

error_reporting(E_ALL);
set_error_handler(static function ($severity, $message, $file, $line) {
	if (error_reporting() & $severity) {
		throw new ErrorException($message, 0, $severity, $file, $line);
	}
	return true;
});

define('ABSPATH', __DIR__ . '/');
define('CYBOCOMA_PLUGIN_DIR', rtrim(getenv('CYBOCOMA_TEST_PLUGIN_DIR') ?: dirname(__DIR__), '/') . '/');
define('CYBOCOMA_PLUGIN_URL', 'https://example.test/plugin/');
define('CYBOCOMA_VERSION', '1.2.3');
define('CYBOCOMA_OPTION_NAME', 'cybocoma_consent_translations');
define('CYBOCOMA_PLUGIN_BASENAME', 'cybokron-consent-manager-translations-yootheme/cybokron-consent-manager-translations-yootheme.php');

/** Mutable state behind the stubs. */
class Test_State {
	public static $options = [];
	public static $transients = [];
	public static $events = [];
	public static $filters = [];
	public static $locale = 'en_US';
	public static $is_admin = false;
	public static $can_manage = true;
	public static $write_fails = false;
	public static $update_plugins = null;
	public static $theme_version = '5.0.17';
	public static $theme_dir = '/nonexistent';
	public static $failures = 0;
	public static $checks = 0;
}

/** Thrown in place of the exit() in wp_send_json_*(). */
class Test_Json_Response extends Exception {
	public $success;
	public $data;
	public $status;

	public function __construct($success, $data, $status) {
		parent::__construct('JSON response');
		$this->success = $success;
		$this->data = $data;
		$this->status = $status;
	}
}

function check($label, $condition) {
	Test_State::$checks++;
	if (!$condition) {
		Test_State::$failures++;
		fwrite(STDERR, "  FAIL: $label\n");
	}
}

function check_same($label, $expected, $actual) {
	check($label . ' - expected ' . var_export($expected, true) . ', got ' . var_export($actual, true), $expected === $actual);
}

function finish_tests() {
	$name = basename($_SERVER['SCRIPT_NAME'], '.php');
	$passed = Test_State::$checks - Test_State::$failures;
	echo (Test_State::$failures ? 'FAILED ' : 'ok     ') . "$name ($passed/" . Test_State::$checks . ")\n";
	exit(Test_State::$failures ? 1 : 0);
}

function __($text, $domain = null) { return $text; }
function esc_html__($text, $domain = null) { return esc_html($text); }
function esc_html_e($text, $domain = null) { echo esc_html($text); }
function esc_attr_e($text, $domain = null) { echo esc_attr($text); }
// Like WordPress, esc_html() and esc_attr() do not encode existing character references again.
function esc_html($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8', false); }
function esc_attr($text) { return esc_html($text); }
function esc_url($url) { return esc_html($url); }
function esc_textarea($text) { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
function selected($a, $b) { echo (string) $a === (string) $b ? ' selected="selected"' : ''; }
function checked($a) { echo $a ? ' checked="checked"' : ''; }
function get_locale() { return Test_State::$locale; }
function get_available_languages() { return []; }
function is_admin() { return Test_State::$is_admin; }
function wp_doing_cron() { return false; }
function sanitize_key($key) { return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $key)); }
function sanitize_text_field($text) { return trim(preg_replace('/<[^>]*>/', '', (string) $text)); }
function sanitize_file_name($name) { return preg_replace('/[^A-Za-z0-9._-]/', '', (string) $name); }
function wp_unslash($value) { return is_array($value) ? array_map('wp_unslash', $value) : stripslashes((string) $value); }
function wp_slash($value) { return is_array($value) ? array_map('wp_slash', $value) : addslashes((string) $value); }
function wp_parse_args($args, $defaults = []) { return array_merge($defaults, (array) $args); }
// Reduced to what matters here: tags other than <a> are removed, encoded text is untouched.
function wp_kses($text, $allowed_html = []) { return preg_replace('~<(?!/?a[\s>])[a-z/!][^>]*>~i', '', (string) $text); }
function wp_kses_post($text) { return (string) $text; }
function wp_generate_uuid4() { static $id = 0; return 'uuid-' . (++$id); }
function maybe_unserialize($value) { return $value; }
function add_action($hook, $callback, $priority = 10, $args = 1) { return add_filter($hook, $callback, $priority, $args); }
function add_filter($hook, $callback, $priority = 10, $args = 1) { Test_State::$filters[$hook][] = [$callback, $args]; return true; }
function apply_filters($hook, $value, ...$rest) {
	foreach (Test_State::$filters[$hook] ?? [] as list($callback, $args)) {
		$value = $callback(...array_slice(array_merge([$value], $rest), 0, $args));
	}
	return $value;
}
function get_option($name, $default = false) { return array_key_exists($name, Test_State::$options) ? Test_State::$options[$name] : $default; }
function update_option($name, $value, $autoload = null) {
	if (Test_State::$write_fails || get_option($name, null) === $value) {
		return false;
	}
	Test_State::$options[$name] = $value;
	return true;
}
function delete_option($name) { unset(Test_State::$options[$name]); return true; }
function wp_cache_get($key, $group = '') { return false; }
function wp_cache_set($key, $value, $group = '', $expire = 0) { return true; }
function wp_cache_delete($key, $group = '') { return true; }
function get_transient($name) { return Test_State::$transients[$name] ?? false; }
function set_transient($name, $value, $expiration = 0) { Test_State::$transients[$name] = $value; return true; }
function delete_transient($name) { unset(Test_State::$transients[$name]); return true; }
function get_site_transient($name) { return get_transient('site_' . $name); }
function set_site_transient($name, $value, $expiration = 0) { return set_transient('site_' . $name, $value); }
function wp_clean_plugins_cache($clear = true) { delete_transient('site_update_plugins'); }
function wp_update_plugins() {
	if (is_callable(Test_State::$update_plugins)) {
		call_user_func(Test_State::$update_plugins);
	}
}
function wp_next_scheduled($hook) { return Test_State::$events[$hook] ?? false; }
function wp_schedule_event($timestamp, $recurrence, $hook) { Test_State::$events[$hook] = $timestamp; return true; }
function wp_unschedule_event($timestamp, $hook) { unset(Test_State::$events[$hook]); return true; }
function current_user_can($capability) { return Test_State::$can_manage && $capability === 'manage_options'; }
function wp_verify_nonce($nonce, $action) { return $nonce === 'valid-' . $action; }
function send_nosniff_header() {}
function send_frame_options_header() {}
function wp_send_json_success($data = null, $status = 200) { throw new Test_Json_Response(true, $data, $status); }
function wp_send_json_error($data = null, $status = 200) { throw new Test_Json_Response(false, $data, $status); }
// JSON is missing from the default list, exactly as in WordPress.
function wp_check_filetype($filename, $mimes = null) {
	foreach ($mimes ?: ['jpg|jpeg' => 'image/jpeg', 'txt' => 'text/plain'] as $extensions => $type) {
		if (preg_match('!\.(' . $extensions . ')$!i', $filename, $match)) {
			return ['ext' => $match[1], 'type' => $type];
		}
	}
	return ['ext' => false, 'type' => false];
}
function get_template() { return 'yootheme'; }
function get_template_directory() { return Test_State::$theme_dir; }
function wp_get_theme($stylesheet = '') {
	return new class {
		public function get($key) { return $key === 'Version' ? Test_State::$theme_version : 'YOOtheme'; }
		public function get_template() { return 'yootheme'; }
	};
}

define('ARRAY_A', 'ARRAY_A');
$wpdb = new class {
	public $options = 'wp_options';
	public function esc_like($text) { return addcslashes($text, '_%\\'); }
	public function prepare($query, $value) { return $value; }
	public function get_col($like) {
		$prefix = stripslashes(rtrim($like, '%'));
		return array_values(array_filter(array_keys(Test_State::$options), static function ($name) use ($prefix) {
			return strpos($name, $prefix) === 0;
		}));
	}
	public function get_results($like, $output) {
		return array_map(static function ($name) {
			return ['option_name' => $name, 'option_value' => Test_State::$options[$name]];
		}, $this->get_col($like));
	}
};

foreach (['strings', 'options', 'health', 'translator', 'updater', 'admin'] as $class) {
	require_once CYBOCOMA_PLUGIN_DIR . "includes/class-$class.php";
}
