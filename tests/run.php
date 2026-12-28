<?php
// phpcs:ignoreFile -- Development-only CLI test runner.
if (PHP_SAPI !== 'cli') {
	exit;
}

$failed = 0;
foreach (glob(__DIR__ . '/test_*.php') as $test) {
	passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($test), $exit_code);
	$failed += $exit_code === 0 ? 0 : 1;
}

echo $failed ? "$failed test file(s) failed\n" : "All tests passed\n";
exit($failed ? 1 : 0);
