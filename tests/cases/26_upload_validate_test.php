<?php

/**
 * Case: Uploads & extended validation.
 *
 * Covers UploadedFile accessors/store, Request::file/hasFile/allFiles,
 * _method spoofing, file/mimes/max file rules, Validator::extend,
 * and the loop/method/dump view directives.
 */

use Mova\Http\Request;
use Mova\Http\UploadedFile;
use Mova\Tests\Runner;
use Mova\Validation\Validator;

$app = app_boot(false);

function upload_entry(string $name, string $content, string $mime = 'text/plain', int $error = UPLOAD_ERR_OK): array
{
    $tmp = storage_path('test-tmp/uploads/' . uniqid('src_', true) . '.tmp');
    @mkdir(dirname($tmp), 0755, true);
    file_put_contents($tmp, $content);

    return [
        'name' => $name,
        'type' => $mime,
        'tmp_name' => $tmp,
        'error' => $error,
        'size' => strlen($content),
    ];
}

return [
    'UploadedFile accessors' => function () {
        $file = new UploadedFile(upload_entry('photo.png', 'PNGDATA', 'image/png'));
        Runner::assertTrue($file->isValid());
        Runner::assertSame('photo.png', $file->getClientOriginalName());
        Runner::assertSame('image/png', $file->getClientMimeType());
        Runner::assertSame(7, $file->getSize());
        Runner::assertSame('png', $file->extension());
        Runner::assertSame(UPLOAD_ERR_OK, $file->getError());
    },

    'UploadedFile invalid on error or missing tmp' => function () {
        $broken = new UploadedFile(upload_entry('a.txt', 'x', 'text/plain', UPLOAD_ERR_PARTIAL));
        Runner::assertFalse($broken->isValid());

        $missing = new UploadedFile(['name' => 'a.txt', 'error' => UPLOAD_ERR_NO_FILE]);
        Runner::assertFalse($missing->isValid());
    },

    'UploadedFile::store persists content' => function () {
        $dir = storage_path('test-tmp/uploads/stored');
        recursive_rmdir($dir);

        $file = new UploadedFile(upload_entry('doc.txt', 'Hello Store'));
        $stored = $file->store($dir);
        Runner::assertTrue(is_string($stored));
        Runner::assertFileExists($stored);
        Runner::assertSame('Hello Store', file_get_contents($stored));

        $invalid = new UploadedFile(['name' => 'x.txt', 'error' => UPLOAD_ERR_NO_FILE]);
        Runner::assertFalse($invalid->store($dir));
    },

    'Request::file/hasFile/allFiles' => function () {
        $_FILES['avatar'] = upload_entry('me.jpg', 'JPGDATA', 'image/jpeg');

        $request = new Request();
        Runner::assertInstanceOf(UploadedFile::class, $request->file('avatar'));
        Runner::assertTrue($request->hasFile('avatar'));
        Runner::assertNull($request->file('missing'));
        Runner::assertFalse($request->hasFile('missing'));
        Runner::assertArrayHasKey('avatar', $request->allFiles());

        unset($_FILES['avatar']);
    },

    'Request honors _method spoofing from POST' => function () {
        reset_superglobals();
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['_method'] = 'PUT';
        Runner::assertSame('PUT', (new Request())->method());

        reset_superglobals();
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['_method'] = 'BREW';
        Runner::assertSame('POST', (new Request())->method());

        reset_superglobals();
        Runner::assertSame('GET', (new Request())->method());
    },

    'Validator file/mimes rules' => function () {
        $png = new UploadedFile(upload_entry('a.png', 'PNG', 'image/png'));
        Runner::assertTrue((new Validator(['f' => $png], ['f' => 'file']))->passes());
        Runner::assertTrue((new Validator(['f' => $png], ['f' => 'mimes:png,jpg']))->passes());
        Runner::assertTrue((new Validator(['f' => $png], ['f' => 'file|mimes:png|max:10']))->passes());

        Runner::assertTrue((new Validator(['f' => $png], ['f' => 'mimes:pdf']))->fails());
        Runner::assertTrue((new Validator(['f' => 'not-a-file'], ['f' => 'file']))->fails());
        Runner::assertTrue((new Validator([], ['f' => 'file']))->passes());
    },

    'Validator max limits file size in KB' => function () {
        $big = new UploadedFile(upload_entry('big.bin', str_repeat('x', 3000), 'application/octet-stream'));
        Runner::assertTrue((new Validator(['f' => $big], ['f' => 'max:1']))->fails());
        Runner::assertTrue((new Validator(['f' => $big], ['f' => 'max:10']))->passes());
    },

    'Validator::extend registers custom rules' => function () {
        Validator::extend('oddlength26', function (string $field, mixed $value): bool|string {
            return is_string($value) && strlen($value) % 2 === 1 ? true : "{$field} must have odd length.";
        });

        Runner::assertTrue((new Validator(['n' => 'abc'], ['n' => 'oddlength26']))->passes());
        $failed = new Validator(['n' => 'abcd'], ['n' => 'oddlength26']);
        Runner::assertTrue($failed->fails());
        Runner::assertStringContains('odd length', $failed->errors()['n'][0]);
    },

    'method_field helper renders spoof input' => function () {
        Runner::assertSame(
            '<input type="hidden" name="_method" value="PUT">',
            method_field('put')
        );
    },

    'View loops/method/dump compile' => function () {
        $view = app('view');
        $method = new ReflectionMethod($view, 'compile');

        $loops = $method->invoke(
            $view,
            "@foreach(\$items as \$i)\nT\n@endforeach\n@for(\$i = 0; \$i < 1; \$i++)\nF\n@endfor\n@while(\$c)\nW\n@endwhile"
        );
        Runner::assertStringContains('foreach ($items as $i):', $loops);
        Runner::assertStringContains('endforeach', $loops);
        Runner::assertStringContains('for ($i = 0; $i < 1; $i++):', $loops);
        Runner::assertStringContains('endfor', $loops);
        Runner::assertStringContains('while ($c):', $loops);
        Runner::assertStringContains('endwhile', $loops);

        $misc = $method->invoke($view, "@method('PUT') @dump(\$x) @dd(\$y)");
        Runner::assertStringContains("method_field('PUT')", $misc);
        Runner::assertStringContains('var_dump($x);', $misc);
        Runner::assertStringContains('var_dump($y); exit;', $misc);
    },
];
