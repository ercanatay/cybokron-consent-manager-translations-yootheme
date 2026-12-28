<?php
// phpcs:ignoreFile -- Development-only CLI script.
/**
 * Check that every version source agrees, optionally with a release tag as well.
 *
 * Usage: php scripts/check-versions.php [tag]
 */

if (PHP_SAPI !== 'cli') {
	exit;
}

$root = dirname(__DIR__) . '/';
$plugin = file_get_contents($root . 'cybokron-consent-manager-translations-yootheme.php');
$readme_txt = file_get_contents($root . 'readme.txt');
$readme_md = file_get_contents($root . 'README.md');
$composer = json_decode(file_get_contents($root . 'composer.json'), true);

$find = static function ($pattern, $text) {
	return preg_match($pattern, $text, $match) ? $match[1] : '(missing)';
};

$versions = [
	'plugin header' => $find('/^ \* Version:\s*(\S+)/m', $plugin),
	'CYBOCOMA_VERSION' => $find("/'CYBOCOMA_VERSION',\s*'([^']+)'/", $plugin),
	'readme.txt Stable tag' => $find('/^Stable tag:\s*(\S+)/m', $readme_txt),
	'readme.txt changelog' => $find('/== Changelog ==\s+= (\S+) =/', $readme_txt),
	'README.md badge' => $find('/badge\/version-([0-9.]+)-/', $readme_md),
	'README.md changelog' => $find('/## 📝 Changelog\s+### (\S+)/u', $readme_md),
	'composer.json' => isset($composer['version']) ? $composer['version'] : '(missing)',
];

if (isset($argv[1])) {
	$versions['release tag'] = preg_replace('/^v/', '', $argv[1]);
}

foreach ($versions as $source => $version) {
	echo str_pad($source, 24) . $version . "\n";
}

if (count(array_unique($versions)) !== 1 || !preg_match('/^\d+\.\d+\.\d+$/', $versions['plugin header'])) {
	fwrite(STDERR, "Version mismatch.\n");
	exit(1);
}

echo "Versions OK\n";
