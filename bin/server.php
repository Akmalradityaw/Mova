#!/usr/bin/env php
<?php

/**
 * MOVA Framework - Development Server Router
 */

$startTime = microtime(true);
$publicPath = dirname(__DIR__) . '/public';
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

// ─── Custom CLI Request Logger ────────────────────────────────
register_shutdown_function(function () use ($startTime, $uri) {
    // Ignore if the request is handled directly by PHP as a static file
    if (http_response_code() === false) {
        return;
    }

    $duration = sprintf("%.2fms", (microtime(true) - $startTime) * 1000);
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $status = http_response_code() ?: 200;
    $time = date('H:i:s');

    // Badge Warna Status Code
    $statusBadge = match (true) {
        $status >= 500 => "\033[41;37;1m {$status} INTERNAL ERROR \033[0m",
        $status >= 400 => "\033[43;30;1m {$status} BAD REQUEST \033[0m",
        $status >= 300 => "\033[44;37;1m {$status} REDIRECT \033[0m",
        default        => "\033[42;30;1m {$status} OK \033[0m",
    };

    // Warna Method HTTP
    $methodColor = match ($method) {
        'GET'    => "\033[32;1mGET   \033[0m",
        'POST'   => "\033[33;1mPOST  \033[0m",
        'PUT'    => "\033[34;1mPUT   \033[0m",
        'DELETE' => "\033[31;1mDELETE\033[0m",
        default  => "\033[35;1m" . str_pad($method, 6) . "\033[0m",
    };

    $timeFormatted = "\033[90m{$time}\033[0m";
    $durationFormatted = "\033[90m{$duration}\033[0m";
    $uriFormatted = "\033[37;1m{$uri}\033[0m";

    $log = sprintf("  %s  %s  %-35s %s  %s\n", $timeFormatted, $methodColor, $uriFormatted, $statusBadge, $durationFormatted);
    
    // Send custom log to STDERR so it is captured by the CLI
    file_put_contents('php://stderr', $log);
});

// ─── Static File Router ────────────────────────────────────────
$file = $publicPath . $uri;
if ($uri !== '/' && file_exists($file) && !is_dir($file)) {
    return false;
}

// ─── Front Controller ──────────────────────────────────────────
require $publicPath . '/index.php';

return true;