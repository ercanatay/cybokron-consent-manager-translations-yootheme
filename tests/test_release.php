<?php
// phpcs:ignoreFile -- Development-only CLI assertions.
require_once __DIR__ . '/bootstrap.php';

$root = dirname(__DIR__) . '/';

function run_script($command) {
	exec($command . ' 2>&1', $output, $exit_code);
	return [$exit_code, implode("\n", $output)];
}

// SEC-04, SEC-08: one version everywhere, and the release tag has to match it.
$script = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . 'scripts/check-versions.php');
list($exit_code, $output) = run_script($script);
check_same("versions agree\n$output", 0, $exit_code);
preg_match('/plugin header\s+(\S+)/', $output, $match);
check_same('matching tag', 0, run_script($script . ' v' . $match[1])[0]);
check_same('wrong tag', 1, run_script($script . ' v0.0.1')[0]);

// SEC-03: actions are pinned and the token is read-only.
$workflows = glob($root . '.github/workflows/*.yml');
check('workflows exist', count($workflows) > 0);
foreach ($workflows as $path) {
	$name = basename($path);
	$yaml = file_get_contents($path);
	preg_match_all('/^\s*(?:-\s*)?uses:\s*(.+)$/m', $yaml, $uses);
	check("$name uses actions", count($uses[1]) > 0);
	foreach ($uses[1] as $action) {
		check("$name pins $action", preg_match('/^[\w.-]+\/[\w.\/-]+@[0-9a-f]{40} # \S+$/', trim($action)) === 1);
	}
	check("$name has read-only top-level permissions", preg_match('/^permissions:\n  contents: read\n(?! )/m', $yaml) === 1);
	check("$name grants nothing else", preg_match('/:\s*write\b|write-all/', $yaml) === 0);
}
$deploy = file_get_contents($root . '.github/workflows/deploy.yml');
$deploy_job = substr($deploy, strpos($deploy, "\n  deploy:"));
check('SVN secrets need the protected environment', preg_match('/^    environment: wordpress-org$/m', $deploy_job) === 1);
check_same('secrets are used in the deploy job only', substr_count($deploy, 'secrets.'), substr_count($deploy_job, 'secrets.'));

// SEC-21: documented numbers.
$count = count(CYBOCOMA_Strings::get_string_keys());
$readme = file_get_contents($root . 'README.md');
$current_readme = substr($readme, 0, strpos($readme, '## 📝 Changelog'));
preg_match_all('/\b(\d+)(?: \w+)? (?:translatable strings|text strings|string keys)/i', $current_readme, $numbers);
check_same('string counts in README.md', array_fill(0, 3, (string) $count), $numbers[1]);
check('string count in readme.txt', strpos(file_get_contents($root . 'readme.txt'), "Translate all $count Consent Manager strings") !== false);
preg_match('/```json\n(\{\n    "banner_text".+?\n\})\n```/s', $current_readme, $example);
check_same('language example has all keys', $count, count((array) json_decode($example[1] ?? '', true)));

finish_tests();
