<?php

namespace Mova\Support\Log;

class Logger
{
    protected string $path;

    protected array $levels = [
        'emergency' => 0,
        'alert'     => 1,
        'critical'  => 2,
        'error'     => 3,
        'warning'   => 4,
        'notice'    => 5,
        'info'      => 6,
        'debug'     => 7,
    ];

    public function __construct(string $path)
    {
        $this->path = $path;
    }

    public function emergency(string $message, array $context = []): void
    {
        $this->log('emergency', $message, $context);
    }

    public function alert(string $message, array $context = []): void
    {
        $this->log('alert', $message, $context);
    }

    public function critical(string $message, array $context = []): void
    {
        $this->log('critical', $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->log('error', $message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->log('warning', $message, $context);
    }

    public function notice(string $message, array $context = []): void
    {
        $this->log('notice', $message, $context);
    }

    public function info(string $message, array $context = []): void
    {
        $this->log('info', $message, $context);
    }

    public function debug(string $message, array $context = []): void
    {
        $this->log('debug', $message, $context);
    }

    protected function log(string $level, string $message, array $context = []): void
    {
        $date = date('Y-m-d');
        $file = $this->path . "/mova-{$date}.log";

        if (!is_dir($this->path)) {
            mkdir($this->path, 0755, true);
        }

        $timestamp = date('Y-m-d H:i:s');
        $contextStr = $context ? ' ' . json_encode($context) : '';
        $line = "[{$timestamp}] " . strtoupper($level) . ": {$message}{$contextStr}\n";

        file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    }
}