<?php

/**
 * Case: Session
 *
 * Tests start idempotent, get/put/flash/old/setOldInput, token/validateToken,
 * regenerate, save/load from file, destroy.
 */

use Mova\Http\Session\Session;
use Mova\Tests\Runner;

$app = app_boot(false);

return [
    'start() generates ID + creates dir' => function () {
        $path = storage_path('framework/sessions');
        recursive_rmdir($path);
        $session = new Session($path);
        $session->start();
        Runner::assertNotNull($session->getId());
        Runner::assertTrue(is_dir($path));
    },

    'start() idempotent — does not regenerate' => function () {
        $path = storage_path('framework/sessions');
        recursive_rmdir($path);
        $session = new Session($path);
        $session->setId('existing-id');
        $session->start();
        $session->start();
        Runner::assertSame('existing-id', $session->getId());
    },

    'put + get + default' => function () {
        $path = storage_path('framework/sessions');
        $session = new Session($path);
        $session->start();
        $session->put('name', 'MOVA');
        Runner::assertSame('MOVA', $session->get('name'));
        Runner::assertNull($session->get('none'));
        Runner::assertSame('fallback', $session->get('none', 'fallback'));
    },

    'flash + old input' => function () {
        $path = storage_path('framework/sessions');
        $session = new Session($path);
        $session->start();
        $session->setOldInput(['email' => 'a@b.com']);
        Runner::assertSame('a@b.com', $session->old('email'));
        Runner::assertNull($session->old('nope'));
    },

    'token() consistent + validateToken' => function () {
        $path = storage_path('framework/sessions');
        $session = new Session($path);
        $session->start();
        $t1 = $session->token();
        $t2 = $session->token();
        Runner::assertSame($t1, $t2, 'token must be stable');
        Runner::assertTrue($session->validateToken($t1));
        Runner::assertFalse($session->validateToken('wrong-token'));
    },

    'regenerate() replaces ID' => function () {
        $path = storage_path('framework/sessions');
        $session = new Session($path);
        $session->setId('old-id');
        $session->start();
        $oldId = $session->getId();
        $session->regenerate();
        Runner::assertNotSame($oldId, $session->getId());
    },

    'save() + load() persistence via file' => function () {
        $path = storage_path('framework/sessions');
        $session = new Session($path);
        $session->setId('persist-id');
        $session->start();
        $session->put('data_key', 'data_value');
        $session->save();

        $file = $path . '/persist-id.sess';
        Runner::assertFileExists($file);

        // Load in a new instance
        $session2 = new Session($path);
        $session2->setId('persist-id');
        $session2->start();
        Runner::assertSame('data_value', $session2->get('data_key'));

        // cleanup
        @unlink($file);
    },

    'save() persists flash for next request' => function () {
        $path = storage_path('framework/sessions');
        $session = new Session($path);
        $session->setId('flash-id');
        $session->start();
        $session->flash('notice', 'hello');
        $session->put('keep', 'ya');
        $session->save();

        $content = file_get_contents($path . '/flash-id.sess');
        Runner::assertStringContains('keep', $content);
        // Flash data is moved to _flashed_prev for the next request lifecycle
        Runner::assertStringContains('_flashed_prev', $content);

        @unlink($path . '/flash-id.sess');
    },

    'destroy() deletes file + clears' => function () {
        $path = storage_path('framework/sessions');
        $session = new Session($path);
        $session->setId('destroy-id');
        $session->start();
        $session->put('x', 1);
        $session->save();
        Runner::assertFileExists($path . '/destroy-id.sess');

        $session->destroy();
        Runner::assertSame(false, file_exists($path . '/destroy-id.sess'));
    },
];
