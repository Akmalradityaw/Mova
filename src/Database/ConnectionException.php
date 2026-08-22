<?php

namespace Mova\Database;

class ConnectionException extends \RuntimeException
{
    public function __construct(string $driver, string $message, int $code = 0, \Throwable $previous = null)
    {
        parent::__construct(
            "[{$driver}] Connection failed: {$message}",
            $code,
            $previous
        );
    }
}