<?php

/**
 * MOVA Framework - Test Suite Runner
 *
 * Usage:
 *   php tests/run.php           # run all test cases
 *   php tests/run.php filter    # run only cases whose name contains 'filter'
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/support/bootstrap.php';
require __DIR__ . '/support/Runner.php';

use Mova\Tests\Runner;

// Buffer all output so setcookie() in middleware does not trigger a
// "headers already sent" warning during tests (CLI without HTTP headers).
ob_start();

$CLI_DIR = __DIR__ . '/cases';
$filter = isset($argv[1]) ? strtolower($argv[1]) : '';

// ─── Header ────────────────────────────────

echo "\n";
echo "  \033[42;30;1m MOVA TEST SUITE \033[0m \033[36;1mv0.9.0\033[0m  \033[90mzero-dependency runner\033[0m\n";
echo "\n";

// ─── Discover cases ────────────────────────

$cases = [];
foreach (glob($CLI_DIR . '/*_test.php') as $file) {
    $name = basename($file, '_test.php');
    if ($filter !== '' && !str_contains(strtolower($name), $filter)) {
        continue;
    }
    $cases[] = [$name, $file];
}

sort($cases);

if (empty($cases)) {
    echo "  \033[43;30;1m INFO \033[0m No test case matches the filter '{$filter}'.\n";
    exit(1);
}

// ─── Run each case ─────────────────────────

Runner::reset();
$groupFailures = [];

foreach ($cases as [$name, $file]) {
    // Reset framework for isolation between cases (Router singleton, etc.)
    app_reset();

    echo "  \033[90m──────────────────────────────────────────────────────────────\033[0m\n";
    echo "  \033[37;1m▶ CASE\033[0m \033[36;1m{$name}\033[0m  \033[90m({$file})\033[0m\n";
    echo "\n";

    // Include the case file. The case must call app_boot() and run tests
    // via the closure registered in $tests.
    $tests = require $file;

    if (!is_array($tests) || empty($tests)) {
        echo "  \033[33;1mSKIP\033[0m  No test registered.\n\n";
        continue;
    }

    $caseStart = Runner::$passed + Runner::$failed;

    foreach ($tests as $testName => $fn) {
        $testStart = Runner::$passed + Runner::$failed;
        try {
            $fn();
            Runner::record(true, $testName);
            // Check whether the test incremented the counter; if not, treat it as an empty pass.
            $added = (Runner::$passed + Runner::$failed) - $testStart;
            if ($added === 0) {
                Runner::record(true, $testName);
            }
            echo "  \033[32;1m[ PASS ]\033[0m  {$testName}\n";
        } catch (Mova\Tests\TestFailure $e) {
            Runner::record(false, $testName, $e);
            echo "  \033[31;1m[ FAIL ]\033[0m  {$testName}\n";
            echo "         \033[31m✗ {$e->getMessage()}\033[0m\n";
        } catch (\Throwable $e) {
            Runner::record(false, $testName, $e);
            $exClass = $e::class;
            echo "  \033[31;1m[ ERROR ]\033[0m  {$testName}\n";
            echo "         \033[31m✗ {$exClass}: {$e->getMessage()}\033[0m\n";
            echo "         \033[90m  at {$e->getFile()}:{$e->getLine()}\033[0m\n";
        }
    }

    $caseAdded = (Runner::$passed + Runner::$failed) - $caseStart;
    echo "\n";
    echo "  \033[90mCase {$name}: {$caseAdded} test(s) — " . Runner::$passed . " total passed, " . Runner::$failed . " total failed\033[0m\n";
    echo "\n";
}

// ─── Summary ───────────────────────────────

// Clean up the test scaffold (storage/test-tmp) that may remain from nested mkdir
recursive_rmdir(storage_path('test-tmp'));

echo "  \033[90m──────────────────────────────────────────────────────────────\033[0m\n";
echo "\n";
echo "  " . Runner::summary() . "\n";
echo "\n";

if (Runner::hasFailures()) {
    ob_end_flush();
    echo "  \033[31;1m✗ SOME TESTS FAILED — check the [ FAIL ] list above.\033[0m\n";
    echo "\n";
    exit(1);
}

ob_end_flush();
echo "  \033[32;1m✓ ALL TESTS PASSED.\033[0m\n";
echo "\n";
exit(0);