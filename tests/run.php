<?php
/**
 * Runs every tests/test-*.php file, each in its own PHP process.
 *
 * Usage: php tests/run.php
 * Exit code 0 when everything passes, 1 otherwise.
 */

$failed = array();
$files  = glob(__DIR__ . '/test-*.php');
sort($files);

foreach ($files as $file) {
    echo basename($file) . "\n";
    passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($file), $code);
    if ($code !== 0) {
        $failed[] = basename($file);
    }
    echo "\n";
}

if ($failed) {
    echo 'FAILED: ' . implode(', ', $failed) . "\n";
    exit(1);
}
echo 'All ' . count($files) . " test files passed.\n";
