<?php

namespace Mova\Http\Session;

class Session
{
    protected ?string $id = null;
    protected array $data;
    protected string $path;
    protected bool $started = false;

    public function __construct(string $path)
    {
        $this->path = $path;
        $this->data = [];
    }

    public function start(): void
    {
        if ($this->started) {
            return;
        }

        if (!is_dir($this->path)) {
            mkdir($this->path, 0755, true);
        }

        // Generate the ID only if it does not yet exist (first request without cookie)
        if (!$this->id) {
            $this->id = $this->generateId();
        }

        $this->load();
        $this->started = true;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function setId(string $id): void
    {
        $this->id = $id;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->data['_flash'] ?? [])) {
            return $this->data['_flash'][$key];
        }

        return $this->data[$key] ?? $default;
    }

    public function put(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function flash(string $key, mixed $value): void
    {
        $this->data['_flash'][$key] = $value;
    }

    public function old(string $key, mixed $default = null): mixed
    {
        $input = $this->get('_old_input', []);

        return is_array($input) ? ($input[$key] ?? $default) : $default;
    }

    public function setOldInput(array $input): void
    {
        $this->flash('_old_input', $input);
    }

    public function token(): string
    {
        if (!isset($this->data['_token'])) {
            $this->data['_token'] = bin2hex(random_bytes(32));
        }

        return $this->data['_token'];
    }

    public function validateToken(string $token): bool
    {
        return hash_equals($this->token(), $token);
    }

    public function regenerate(): void
    {
        $this->deleteFile();
        $this->id = $this->generateId();
        $this->save();
    }

    public function save(): void
    {
        if (!$this->started) {
            return;
        }

        // Clear flashes from the previous request (already consumed).
        if (isset($this->data['_flashed_prev'])) {
            foreach (array_keys($this->data['_flashed_prev']) as $key) {
                unset($this->data['_flash'][$key], $this->data[$key]);
            }
            unset($this->data['_flashed_prev']);
        }

        // Snapshot current flashes so they survive to the next request, then clear.
        if (isset($this->data['_flash'])) {
            $this->data['_flashed_prev'] = $this->data['_flash'];
        }

        file_put_contents($this->getFilePath(), serialize($this->data), LOCK_EX);
    }

    public function destroy(): void
    {
        $this->deleteFile();
        $this->data = [];
        $this->started = false;
    }

    protected function load(): void
    {
        $file = $this->getFilePath();

        if (file_exists($file)) {
            $this->data = unserialize(file_get_contents($file)) ?: [];
        }
    }

    protected function getFilePath(): string
    {
        return $this->path . '/' . $this->id . '.sess';
    }

    protected function deleteFile(): void
    {
        $file = $this->getFilePath();

        if (file_exists($file)) {
            unlink($file);
        }
    }

    protected function generateId(): string
    {
        return bin2hex(random_bytes(32));
    }
}
