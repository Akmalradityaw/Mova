<?php

namespace Mova\View;

class View
{
    protected string $viewPath;
    protected array $shared = [];

    public function __construct(string $viewPath)
    {
        $this->viewPath = rtrim($viewPath, '/\\');
    }

    /**
     * Render view .glass.php file.
     */
    public function render(string $__name, array $data = []): string
    {
        $__file = $this->viewPath . DIRECTORY_SEPARATOR . str_replace('.', DIRECTORY_SEPARATOR, $__name) . '.glass.php';

        if (!file_exists($__file)) {
            throw new \RuntimeException("View [{$__name}] not found at: {$__file}");
        }

        // Read source, compile directives, then include the result
        $__compiled = $this->compile(file_get_contents($__file));

        // Inject session errors & old input into the view scope.
        [$__errors, $__old] = $this->getSessionState();

        // Extract data into local variables (using the internal $__ prefix so it does not
        // collide with data keys such as 'name' / 'file' / 'data' / 'content').
        extract(array_merge($this->shared, $data, [
            '__errors' => $__errors,
            '__old'    => $__old,
        ]), EXTR_SKIP);

        // Capture output dari file terkompilasi
        ob_start();
        try {
            eval('?>' . $__compiled);
        } finally {
            $content = ob_get_clean();
        }

        return $content;
    }

    /**
     * Read flashed validation errors and old input from the session.
     *
     * @return array{0: array, 1: array}
     */
    protected function getSessionState(): array
    {
        $errors = [];
        $old = [];

        try {
            $session = app('session');
            if ($session) {
                $errors = $session->get('_errors', []);
                $old = $session->get('_old_input', []);
            }
        } catch (\Throwable) {
            // Session not available — fall back to an empty array.
        }

        return [is_array($errors) ? $errors : [], is_array($old) ? $old : []];
    }

    /**
     * Compile .glass directives.
     */
    protected function compile(string $content): string
    {
        // {{-- comment --}} → removed entirely
        $content = preg_replace('/\{\{--.*?--\}\}/s', '', $content);

        // @env('key') ... @endenv → include if env matches
        $content = $this->compileEnvBlocks($content);

        // @csrf → hidden CSRF field
        $content = preg_replace('/@csrf/', '<?php echo csrf_field(); ?>', $content);

        // @if / @elseif / @else / @endif
        $content = preg_replace('/@if\s*\((.+)\)/', '<?php if ($1): ?>', $content);
        $content = preg_replace('/@elseif\s*\((.+)\)/', '<?php elseif ($1): ?>', $content);
        $content = preg_replace('/@else\b/', '<?php else: ?>', $content);
        $content = preg_replace('/@endif\b/', '<?php endif; ?>', $content);

        // @auth / @endauth
        $content = preg_replace('/@auth\b/', '<?php if (auth()->check()): ?>', $content);
        $content = preg_replace('/@endauth\b/', '<?php endif; ?>', $content);

        // @guest / @endguest
        $content = preg_replace('/@guest\b/', '<?php if (auth()->guest()): ?>', $content);
        $content = preg_replace('/@endguest\b/', '<?php endif; ?>', $content);

        // @role('admin') ... @endrole
        $content = preg_replace_callback(
            '/@role\(\s*[\'"]([^\'"]+)[\'"]\s*\)/',
            function ($matches) {
                $role = var_export($matches[1], true);

                return "<?php if (auth()->check() && auth()->hasRole({$role})): ?>";
            },
            $content
        );
        $content = preg_replace('/@endrole\b/', '<?php endif; ?>', $content);

        // @can('posts.edit') ... @endcan
        $content = preg_replace_callback(
            '/@can\(\s*[\'"]([^\'"]+)[\'"]\s*\)/',
            function ($matches) {
                $permission = var_export($matches[1], true);

                return "<?php if (auth()->check() && auth()->can({$permission})): ?>";
            },
            $content
        );
        $content = preg_replace('/@endcan\b/', '<?php endif; ?>', $content);

        // @foreach ($items as $item) ... @endforeach
        $content = preg_replace('/@foreach\s*\((.+)\)/', '<?php foreach ($1): ?>', $content);
        $content = preg_replace('/@endforeach\b/', '<?php endforeach; ?>', $content);

        // @for ($i = 0; $i < 3; $i++) ... @endfor
        $content = preg_replace('/@for\s*\((.+)\)/', '<?php for ($1): ?>', $content);
        $content = preg_replace('/@endfor\b/', '<?php endfor; ?>', $content);

        // @while (...) ... @endwhile
        $content = preg_replace('/@while\s*\((.+)\)/', '<?php while ($1): ?>', $content);
        $content = preg_replace('/@endwhile\b/', '<?php endwhile; ?>', $content);

        // @method('PUT') → hidden _method field for HTTP verb spoofing
        $content = preg_replace_callback(
            '/@method\(\s*[\'"]([^\'"]+)[\'"]\s*\)/',
            function ($matches) {
                $method = var_export(strtoupper($matches[1]), true);

                return "<?php echo method_field({$method}); ?>";
            },
            $content
        );

        // @dump($var) → var_dump without halting; @dd($var) → dump and halt
        $content = preg_replace_callback(
            '/@(dump|dd)\(\s*(.+?)\s*\)/',
            function ($matches) {
                if ($matches[1] === 'dd') {
                    return "<?php var_dump({$matches[2]}); exit; ?>";
                }

                return "<?php var_dump({$matches[2]}); ?>";
            },
            $content
        );

        // @error('field') ... @enderror → wrap body in a check for that field
        $content = preg_replace_callback(
            '/@error\(\s*[\'"]([a-zA-Z0-9_.-]+)[\'"]\s*\)(.*?)@enderror/s',
            function ($matches) {
                $field = var_export($matches[1], true);

                return "<?php if (isset(\$__errors[{$field}]) && !empty(\$__errors[{$field}])): ?>{$matches[2]}<?php endif; ?>";
            },
            $content
        );

        // @old('field') → escaped old input
        $content = preg_replace_callback(
            '/@old\(\s*[\'"]([a-zA-Z0-9_.-]+)[\'"]\s*\)/',
            function ($matches) {
                $field = var_export($matches[1], true);

                return "<?php echo htmlspecialchars(\$__old[{$field}] ?? '', ENT_QUOTES, 'UTF-8'); ?>";
            },
            $content
        );

        // @include('view.name')
        $content = preg_replace_callback(
            '/@include\(\s*[\'"]([a-zA-Z0-9_\/.-]+)[\'"]\s*\)/',
            function ($matches) {
                $name = var_export($matches[1], true);

                return "<?php echo view({$name}); ?>";
            },
            $content
        );

        // {!! $var !!} → raw echo
        $content = preg_replace('/\{!!\s*(.+?)\s*!!\}/', '<?php echo $1; ?>', $content);

        // {{ $var }} → escaped echo
        $content = preg_replace('/\{\{\s*(.+?)\s*\}\}/', '<?php echo htmlspecialchars($1 ?? "", ENT_QUOTES, "UTF-8"); ?>', $content);

        return $content;
    }

    /**
     * Compile blok @env('key') ... @endenv.
     */
    protected function compileEnvBlocks(string $content): string
    {
        $pattern = '/@env\(\s*[\'"]([^\'"]+)[\'"]\s*\)(.*?)@endenv/s';

        return preg_replace_callback($pattern, function ($matches) {
            $environment = $matches[1];
            $body = $matches[2];

            return "<?php if (env('APP_ENV') === '{$environment}'): ?>" . $body . "<?php endif; ?>";
        }, $content);
    }

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }
}
