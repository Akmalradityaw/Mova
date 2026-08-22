<?php

namespace Mova\Storage;

class Filesystem
{
    protected string $root;

    public function __construct(string $root)
    {
        $this->root = rtrim($root, '/');
    }

    /**
     * Write file.
     */
    public function put(string $path, string $content): bool
    {
        $fullPath = $this->fullPath($path);
        $dir = dirname($fullPath);

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return file_put_contents($fullPath, $content, LOCK_EX) !== false;
    }

    /**
     * Append content to file.
     */
    public function append(string $path, string $content): bool
    {
        $fullPath = $this->fullPath($path);
        $dir = dirname($fullPath);

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return file_put_contents($fullPath, $content, FILE_APPEND | LOCK_EX) !== false;
    }

    /**
     * Get file content.
     */
    public function get(string $path): ?string
    {
        $fullPath = $this->fullPath($path);
        return file_exists($fullPath) ? file_get_contents($fullPath) : null;
    }

    /**
     * Delete file.
     */
    public function delete(string $path): bool
    {
        $fullPath = $this->fullPath($path);
        if (file_exists($fullPath)) {
            return unlink($fullPath);
        }
        return false;
    }

    /**
     * Check if file exists.
     */
    public function exists(string $path): bool
    {
        return file_exists($this->fullPath($path));
    }

    /**
     * Get file size.
     */
    public function size(string $path): int
    {
        $fullPath = $this->fullPath($path);
        return file_exists($fullPath) ? filesize($fullPath) : 0;
    }

    /**
     * List files in directory.
     */
    public function files(string $directory = ''): array
    {
        $fullPath = $this->fullPath($directory);
        if (!is_dir($fullPath)) return [];

        $files = [];
        foreach (glob($fullPath . '/*') as $file) {
            if (is_file($file)) {
                $files[] = basename($file);
            }
        }
        return $files;
    }

    /**
     * List all directories.
     */
    public function directories(string $directory = ''): array
    {
        $fullPath = $this->fullPath($directory);
        if (!is_dir($fullPath)) return [];

        $dirs = [];
        foreach (glob($fullPath . '/*', GLOB_ONLYDIR) as $dir) {
            $dirs[] = basename($dir);
        }
        return $dirs;
    }

    /**
     * Create directory.
     */
    public function makeDirectory(string $path): bool
    {
        $fullPath = $this->fullPath($path);
        if (!is_dir($fullPath)) {
            return mkdir($fullPath, 0755, true);
        }
        return true;
    }

    /**
     * Delete directory.
     */
    public function deleteDirectory(string $path): bool
    {
        $fullPath = $this->fullPath($path);
        if (is_dir($fullPath)) {
            return rmdir($fullPath);
        }
        return false;
    }

    // ─── Internal ────────────────────────────

    protected function fullPath(string $path): string
    {
        return $this->root . '/' . ltrim($path, '/');
    }
}