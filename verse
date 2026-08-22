#!/usr/bin/env php
<?php

/**
 * MOVA Framework - Verse CLI
 *
 * Command Line Interface for the MOVA Framework.
 * "Verse" is the primary CLI tool of MOVA.
 */

define('MOVA_CLI', true);

// ─────────────────────────────────────────
// Load autoloader
// ─────────────────────────────────────────
$autoloadPaths = [
    __DIR__ . '/vendor/autoload.php',
    __DIR__ . '/../../autoload.php',
];

$autoloader = null;
foreach ($autoloadPaths as $path) {
    if (file_exists($path)) {
        require $path;
        $autoloader = true;
        break;
    }
}

if (!$autoloader) {
    fwrite(STDERR, "Error: Autoloader not found. Run 'composer install'.\n");
    exit(1);
}

// ─────────────────────────────────────────
// Bootstrap the application
// ─────────────────────────────────────────
$app = require __DIR__ . '/bootstrap/app.php';

// ─────────────────────────────────────────
// Resolve kernel CLI dari container
// ─────────────────────────────────────────
$kernel = $app->make(\Mova\Console\Kernel::class);

// ─────────────────────────────────────────
// Parse arguments & run the command
// ─────────────────────────────────────────
$args = $argv;
array_shift($args); // Drop "verse"

$exitCode = $kernel->handle($args);
exit($exitCode);