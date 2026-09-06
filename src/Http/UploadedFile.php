<?php

namespace Mova\Http;

class UploadedFile
{
    public function __construct(protected array $file)
    {
    }

    public function getError(): int
    {
        return (int) ($this->file['error'] ?? UPLOAD_ERR_NO_FILE);
    }

    public function isValid(): bool
    {
        return $this->getError() === UPLOAD_ERR_OK
            && is_string($this->getPathname())
            && $this->getPathname() !== ''
            && file_exists($this->getPathname());
    }

    public function getPathname(): ?string
    {
        $tmp = $this->file['tmp_name'] ?? null;

        return is_string($tmp) ? $tmp : null;
    }

    public function getClientOriginalName(): string
    {
        return (string) ($this->file['name'] ?? '');
    }

    public function getClientMimeType(): string
    {
        return (string) ($this->file['type'] ?? '');
    }

    public function getSize(): int
    {
        return (int) ($this->file['size'] ?? 0);
    }

    public function extension(): string
    {
        return strtolower(pathinfo($this->getClientOriginalName(), PATHINFO_EXTENSION));
    }

    /**
     * Move the uploaded file to a directory. Returns the stored path
     * or false on failure. Falls back to rename() outside HTTP uploads
     * (CLI / tests) where move_uploaded_file() refuses to work.
     */
    public function store(string $directory, ?string $name = null): string|false
    {
        if (!$this->isValid()) {
            return false;
        }

        if (!is_dir($directory)) {
            @mkdir($directory, 0755, true);
        }

        $name ??= $this->uniqueName();
        $target = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $name;

        $moved = @move_uploaded_file($this->getPathname(), $target);

        if (!$moved) {
            $moved = @rename($this->getPathname(), $target);
        }

        return $moved ? $target : false;
    }

    protected function uniqueName(): string
    {
        $extension = $this->extension();

        return bin2hex(random_bytes(16)) . ($extension !== '' ? '.' . $extension : '');
    }
}
