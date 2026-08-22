<?php

namespace Mova\Console;

class Stub
{
    protected string $stubDir;

    public function __construct()
    {
        $this->stubDir = __DIR__ . '/stubs';
    }

    /**
     * Load stub file and replace placeholder.
     */
    public function render(string $name, array $replacements = []): string
    {
        $path = $this->stubDir . '/' . $name . '.stub';

        if (!file_exists($path)) {
            throw new \RuntimeException("Stub '{$name}' not found at: {$path}");
        }

        $content = file_get_contents($path);

        foreach ($replacements as $key => $value) {
            $content = str_replace('{{ ' . $key . ' }}', $value, $content);
        }

        return $content;
    }

    /**
     * Render stub directly to file.
     */
    public function generate(string $stubName, string $targetPath, array $replacements = []): void
    {
        $content = $this->render($stubName, $replacements);

        $dir = dirname($targetPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents($targetPath, $content);
    }
}