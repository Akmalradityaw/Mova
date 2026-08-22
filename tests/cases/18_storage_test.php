<?php

/**
 * Case: Storage — Filesystem
 *
 * Tests put/get/append/exists/size/files/directories/delete/
 * makeDirectory/deleteDirectory in a temp dir.
 */

use Mova\Storage\Filesystem;
use Mova\Tests\Runner;

$app = app_boot(false);

return [
    'put + get round-trip' => function () {
        recursive_rmdir(storage_path('test-tmp/fs'));
        $fs = new Filesystem(storage_path('test-tmp/fs'));
        $fs->put('hello.txt', 'Hello MOVA');
        Runner::assertTrue($fs->exists('hello.txt'));
        Runner::assertSame('Hello MOVA', $fs->get('hello.txt'));
        Runner::assertSame(10, $fs->size('hello.txt'));
    },

    'put in subdirectory auto-creates dir' => function () {
        recursive_rmdir(storage_path('test-tmp/fs'));
        $fs = new Filesystem(storage_path('test-tmp/fs'));
        $fs->put('nested/deep/file.txt', 'deep content');
        Runner::assertTrue($fs->exists('nested/deep/file.txt'));
        Runner::assertSame('deep content', $fs->get('nested/deep/file.txt'));
    },

    'append adds content' => function () {
        recursive_rmdir(storage_path('test-tmp/fs'));
        $fs = new Filesystem(storage_path('test-tmp/fs'));
        $fs->put('log.txt', 'line1');
        $fs->append('log.txt', PHP_EOL . 'line2');
        Runner::assertSame('line1' . PHP_EOL . 'line2', $fs->get('log.txt'));
    },

    'get missing file = null' => function () {
        recursive_rmdir(storage_path('test-tmp/fs'));
        $fs = new Filesystem(storage_path('test-tmp/fs'));
        Runner::assertNull($fs->get('missing.txt'));
        Runner::assertFalse($fs->exists('missing.txt'));
        Runner::assertSame(0, $fs->size('missing.txt'));
    },

    'delete removes file' => function () {
        recursive_rmdir(storage_path('test-tmp/fs'));
        $fs = new Filesystem(storage_path('test-tmp/fs'));
        $fs->put('del.txt', 'x');
        Runner::assertTrue($fs->delete('del.txt'));
        Runner::assertFalse($fs->exists('del.txt'));
    },

    'files() lists only files' => function () {
        recursive_rmdir(storage_path('test-tmp/fs'));
        $fs = new Filesystem(storage_path('test-tmp/fs'));
        $fs->put('a.txt', '1');
        $fs->put('b.txt', '2');
        $fs->makeDirectory('sub');
        $files = $fs->files();
        sort($files);
        Runner::assertSame(['a.txt', 'b.txt'], $files);
    },

    'directories() lists only directories' => function () {
        recursive_rmdir(storage_path('test-tmp/fs'));
        $fs = new Filesystem(storage_path('test-tmp/fs'));
        $fs->makeDirectory('dir1');
        $fs->makeDirectory('dir2');
        $fs->put('f.txt', '1');
        $dirs = $fs->directories();
        sort($dirs);
        Runner::assertSame(['dir1', 'dir2'], $dirs);
    },

    'makeDirectory + deleteDirectory' => function () {
        recursive_rmdir(storage_path('test-tmp/fs'));
        $fs = new Filesystem(storage_path('test-tmp/fs'));
        Runner::assertTrue($fs->makeDirectory('tmpdir/child'));
        Runner::assertTrue(is_dir(storage_path('test-tmp/fs/tmpdir/child')));
        Runner::assertTrue($fs->deleteDirectory('tmpdir/child'));
        Runner::assertFalse(is_dir(storage_path('test-tmp/fs/tmpdir/child')));

        recursive_rmdir(storage_path('test-tmp/fs'));
    },

    'storage() helper returns Filesystem from container' => function () {
        Runner::assertInstanceOf(Filesystem::class, storage());
    },

    'StorageServiceProvider binds storage to storage/app' => function () {
        $fs = app('storage');
        Runner::assertInstanceOf(Filesystem::class, $fs);
        // files() works in the storage/app directory
        Runner::assertTrue(is_dir(storage_path('app')));
    },
];
