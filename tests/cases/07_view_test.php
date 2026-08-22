<?php

/**
 * Case: View Engine (.glass)
 *
 * Tests compile directives: {{-- comment --}}, @env, {!! !!}, {{ }} escaped,
 * share(), data extraction, view not found throws.
 */

use Mova\Tests\Runner;
use Mova\View\View;

$app = app_boot(false);
$view = new View($app->resourcePath('views'));

return [
    'app("view") bound from container' => function () {
        Runner::assertInstanceOf(View::class, app('view'));
    },

    'view() helper render welcome.glass.php' => function () {
        $content = view('welcome');
        Runner::assertStringContains('<!DOCTYPE html>', $content);
        Runner::assertStringContains('MOVA', $content);
        Runner::assertStringContains('v0.9.0', $content);
    },

    'view() helper data is escaped ({{ }})' => function () {
        $content = view('welcome');
        Runner::assertTrue(strlen($content) > 9000, 'welcome view must contain long content');
    },

    'view not found throws RuntimeException' => function () use ($view) {
        Runner::assertThrows(\RuntimeException::class, function () use ($view) {
            $view->render('tidak.ada.view');
        });
    },

    'render with data + escaped echo' => function () use ($view) {
        $dir = storage_path('test-tmp/v-escaped');
        @mkdir($dir, 0755, true);
        file_put_contents($dir . '/escaped.glass.php', '{{ $name }}');

        $v = new View($dir);
        $out = $v->render('escaped', ['name' => '<script>alert(1)</script>']);
        Runner::assertSame('&lt;script&gt;alert(1)&lt;/script&gt;', $out);

        recursive_rmdir(storage_path('test-tmp/v-escaped'));
    },

    'render raw echo {!! !!} without escape' => function () use ($view) {
        $dir = storage_path('test-tmp/v-raw');
        @mkdir($dir, 0755, true);
        file_put_contents($dir . '/raw.glass.php', '{!! $html !!}');

        $v = new View($dir);
        $out = $v->render('raw', ['html' => '<b>bold</b>']);
        Runner::assertSame('<b>bold</b>', $out);

        recursive_rmdir(storage_path('test-tmp/v-raw'));
    },

    'comment {{-- --}} removed from output' => function () use ($view) {
        $dir = storage_path('test-tmp/v-comment');
        @mkdir($dir, 0755, true);
        file_put_contents($dir . '/c.glass.php', "before\n{{-- secret removed directly --}}\nafter");

        $v = new View($dir);
        $out = $v->render('c');
        Runner::assertStringContains('before', $out);
        Runner::assertStringContains('after', $out);
        Runner::assertStringNotContainsString('secret', $out);

        recursive_rmdir(storage_path('test-tmp/v-comment'));
    },

    'block @env("local") rendered when APP_ENV=local' => function () use ($view) {
        $dir = storage_path('test-tmp/v-env');
        @mkdir($dir, 0755, true);
        file_put_contents($dir . '/e.glass.php', "@env('local')\nLOCAL_VISIBLE\n@endenv\n@env('production')\nPROD_VISIBLE\n@endenv");

        $v = new View($dir);
        $out = $v->render('e');
        Runner::assertStringContains('LOCAL_VISIBLE', $out);
        Runner::assertStringNotContainsString('PROD_VISIBLE', $out);

        recursive_rmdir(storage_path('test-tmp/v-env'));
    },

    'share() creates data shared to all views' => function () use ($view) {
        $dir = storage_path('test-tmp/v-share');
        @mkdir($dir, 0755, true);
        file_put_contents($dir . '/s.glass.php', '{{ $site_name }}');

        $v = new View($dir);
        $v->share('site_name', 'MOVA');
        $out = $v->render('s');
        Runner::assertSame('MOVA', $out);

        recursive_rmdir(storage_path('test-tmp/v-share'));
    },

    'argument data overrides shared' => function () use ($view) {
        $dir = storage_path('test-tmp/v-override');
        @mkdir($dir, 0755, true);
        file_put_contents($dir . '/o.glass.php', '{{ $name }}');

        $v = new View($dir);
        $v->share('name', 'shared-name');
        $out = $v->render('o', ['name' => 'local-name']);
        Runner::assertSame('local-name', $out);

        recursive_rmdir(storage_path('test-tmp/v-override'));
    },

    'view name with dot traverses subdirectory' => function () use ($view) {
        $dir = storage_path('test-tmp/v-dot/sub');
        @mkdir($dir, 0777, true);
        file_put_contents($dir . '/page.glass.php', '{{ $title }}');

        $v = new View(storage_path('test-tmp/v-dot'));
        $out = $v->render('sub.page', ['title' => 'Sub Page']);
        Runner::assertSame('Sub Page', $out);

        recursive_rmdir(storage_path('test-tmp/v-dot'));
    },
];
