<?php

/**
 * Case: Cache — file & array drivers
 *
 * Tests put/get/has/remember/forget/forever/flush plus the cache()
 * helper. Uses storage/test-tmp so the runner cleanup removes artifacts.
 */

use Mova\Support\Cache;
use Mova\Tests\Runner;

$app = app_boot(false);

function cache_sandbox(): Cache
{
    recursive_rmdir(storage_path('test-tmp/cache'));
    return new Cache(storage_path('test-tmp/cache'), 'file', 300);
}

return [
    'cache() helper resolves Cache instance' => function () {
        Runner::assertInstanceOf(Cache::class, app('cache'));
        Runner::assertInstanceOf(Cache::class, cache());
    },

    'file driver put + get round-trip' => function () {
        $cache = cache_sandbox();
        Runner::assertTrue($cache->put('greeting', 'Hello MOVA'));
        Runner::assertSame('Hello MOVA', $cache->get('greeting'));
        Runner::assertTrue($cache->has('greeting'));
    },

    'get missing key returns default' => function () {
        $cache = cache_sandbox();
        Runner::assertNull($cache->get('nope'));
        Runner::assertSame('fallback', $cache->get('nope', 'fallback'));
        Runner::assertSame('lazy', $cache->get('nope', fn () => 'lazy'));
        Runner::assertFalse($cache->has('nope'));
    },

    'expired entry behaves as miss' => function () {
        $cache = cache_sandbox();
        $cache->put('old', 'stale', -10);
        Runner::assertFalse($cache->has('old'));
        Runner::assertSame('fresh', $cache->get('old', 'fresh'));
    },

    'remember() runs callback once' => function () {
        $cache = cache_sandbox();
        $runs = 0;
        $first = $cache->remember('computed', 300, function () use (&$runs) {
            $runs++;
            return 'value-' . $runs;
        });
        $second = $cache->remember('computed', 300, function () use (&$runs) {
            $runs++;
            return 'value-' . $runs;
        });
        Runner::assertSame('value-1', $first);
        Runner::assertSame('value-1', $second);
        Runner::assertSame(1, $runs);
    },

    'forever() persists without TTL pressure' => function () {
        $cache = cache_sandbox();
        Runner::assertTrue($cache->forever('perm', ['a' => 1]));
        Runner::assertTrue($cache->has('perm'));
        Runner::assertSame(['a' => 1], $cache->get('perm'));
    },

    'forget() removes entry' => function () {
        $cache = cache_sandbox();
        $cache->put('temp', 'x');
        Runner::assertTrue($cache->forget('temp'));
        Runner::assertFalse($cache->has('temp'));
        Runner::assertFalse($cache->forget('temp'));
    },

    'array driver is isolated from file driver' => function () {
        $file = cache_sandbox();
        $memory = new Cache(storage_path('test-tmp/cache'), 'array', 300);
        $memory->put('k', 'mem');
        Runner::assertSame('mem', $memory->get('k'));
        Runner::assertFalse($file->has('k'));
        Runner::assertTrue($memory->flush());
        Runner::assertFalse($memory->has('k'));
    },
];
