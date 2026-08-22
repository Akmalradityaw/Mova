<?php

/**
 * MOVA Framework - Mini Test Runner (zero-dependency)
 *
 * Assertion helpers + PASS/FAIL counter with MOVA colors.
 * Each test case shows [PASS] / [FAIL] and throws TestFailure.
 */

namespace Mova\Tests;

class TestFailure extends \RuntimeException
{
}

class Runner
{
    public static int $passed = 0;
    public static int $failed = 0;
    public static array $failures = [];

    // ─── Asserts ────────────────────────────

    public static function assertTrue(bool $condition, string $message = 'expected true'): void
    {
        if ($condition !== true) {
            throw new TestFailure($message . ' (got false)');
        }
    }

    public static function assertFalse(bool $condition, string $message = 'expected false'): void
    {
        if ($condition !== false) {
            throw new TestFailure($message . ' (got true)');
        }
    }

    public static function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            throw new TestFailure(
                $message . " expected [" . self::format($expected) . "] got [" . self::format($actual) . "]"
            );
        }
    }

    public static function assertNotSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected === $actual) {
            throw new TestFailure($message . " both are [" . self::format($expected) . "]");
        }
    }

    public static function assertNull(mixed $value, string $message = 'expected null'): void
    {
        if ($value !== null) {
            throw new TestFailure($message . ' got [' . self::format($value) . ']');
        }
    }

    public static function assertNotNull(mixed $value, string $message = 'expected not null'): void
    {
        if ($value === null) {
            throw new TestFailure($message . ' (got null)');
        }
    }

    public static function assertInstanceOf(string $class, mixed $value, string $message = ''): void
    {
        if (!$value instanceof $class) {
            throw new TestFailure($message . " expected instance of {$class}, got [" . self::format($value) . "]");
        }
    }

    public static function assertContains(mixed $needle, array $haystack, string $message = ''): void
    {
        if (!in_array($needle, $haystack, true)) {
            throw new TestFailure($message . " array does not contain [" . self::format($needle) . "]");
        }
    }

    public static function assertArrayHasKey(string|int $key, array $array, string $message = ''): void
    {
        if (!array_key_exists($key, $array)) {
            throw new TestFailure($message . " array does not have key [{$key}]");
        }
    }

    public static function assertCount(int $expected, array $array, string $message = ''): void
    {
        $actual = count($array);
        if ($actual !== $expected) {
            throw new TestFailure($message . " expected {$expected} items, got {$actual}");
        }
    }

    public static function assertStringContains(string $needle, string $haystack, string $message = ''): void
    {
        if (!str_contains($haystack, $needle)) {
            throw new TestFailure($message . " string does not contain [{$needle}]");
        }
    }

    public static function assertStringNotContains(string $needle, string $haystack, string $message = ''): void
    {
        if (str_contains($haystack, $needle)) {
            throw new TestFailure($message . " string contains [{$needle}]");
        }
    }

    public static function assertStringNotContainsString(string $needle, string $haystack, string $message = ''): void
    {
        self::assertStringNotContains($needle, $haystack, $message);
    }

    public static function assertStartsWith(string $prefix, string $value, string $message = ''): void
    {
        if (!str_starts_with($value, $prefix)) {
            throw new TestFailure($message . " [{$value}] does not start with [{$prefix}]");
        }
    }

    public static function assertFileExists(string $path, string $message = ''): void
    {
        if (!file_exists($path)) {
            throw new TestFailure($message . " file does not exist: {$path}");
        }
    }

    public static function assertThrows(string $exceptionClass, callable $fn, string $message = ''): void
    {
        try {
            $fn();
        } catch (\Throwable $e) {
            if ($e instanceof $exceptionClass) {
                return;
            }
            throw new TestFailure($message . " expected {$exceptionClass}, got " . $e::class . ': ' . $e->getMessage());
        }
        throw new TestFailure($message . " expected {$exceptionClass}, but no exception was thrown");
    }

    // ─── Counters ───────────────────────────

    public static function record(bool $ok, string $testName, ?\Throwable $e = null): void
    {
        if ($ok) {
            static::$passed++;
            return;
        }

        static::$failed++;
        $message = $e ? $e->getMessage() : '';
        static::$failures[] = [$testName, $message];
    }

    public static function reset(): void
    {
        static::$passed = 0;
        static::$failed = 0;
        static::$failures = [];
    }

    public static function summary(): string
    {
        $total = static::$passed + static::$failed;
        $color = static::$failed === 0 ? "\033[32;1m" : "\033[31;1m";
        return sprintf(
            "\033[42;30;1m RESULT \033[0m  %s%d passed\033[0m, \033[31;1m%d failed\033[0m  \033[90m(%d total)\033[0m",
            $color,
            static::$passed,
            static::$failed,
            $total
        );
    }

    public static function hasFailures(): bool
    {
        return static::$failed > 0;
    }

    protected static function format(mixed $value): string
    {
        if (is_bool($value)) return $value ? 'true' : 'false';
        if (is_null($value)) return 'null';
        if (is_array($value)) return json_encode($value);
        if (is_object($value)) return $value::class;
        return (string) $value;
    }
}
