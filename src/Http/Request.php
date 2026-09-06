<?php

namespace Mova\Http;

use Mova\Http\Session\Session;
use Mova\Validation\Validator;
use Mova\Validation\ValidationException;

#[\AllowDynamicProperties]
class Request
{
    protected array $query;
    protected array $body;
    protected array $server;
    protected array $params = [];
    protected string $method;
    protected string $uri;
    protected ?Session $session = null;
    protected array $errors = [];

    public function __construct()
    {
        $this->query = $_GET;
        $this->body = $_POST;
        $this->server = $_SERVER;
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $this->uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

        // HTTP verb spoofing for HTML forms: <input name="_method" value="PUT">
        // paired with the @method('PUT') view directive.
        if ($this->method === 'POST' && isset($this->body['_method'])) {
            $spoofed = strtoupper(trim((string) $this->body['_method']));
            if (in_array($spoofed, ['PUT', 'PATCH', 'DELETE'], true)) {
                $this->method = $spoofed;
            }
        }
    }

    public function method(): string
    {
        return $this->method;
    }

    public function uri(): string
    {
        return $this->uri;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->query, $this->body);
    }

    public function only(array $keys): array
    {
        $data = $this->all();

        return array_intersect_key($data, array_flip($keys));
    }

    public function header(string $key, mixed $default = null): mixed
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $key));

        return $this->server[$key] ?? $default;
    }

    public function cookie(string $key, mixed $default = null): mixed
    {
        return $_COOKIE[$key] ?? $default;
    }

    public function file(string $key): ?UploadedFile
    {
        if (!isset($_FILES[$key]) || !is_array($_FILES[$key])) {
            return null;
        }

        return new UploadedFile($_FILES[$key]);
    }

    public function hasFile(string $key): bool
    {
        return $this->file($key)?->isValid() ?? false;
    }

    /**
     * All uploaded files as name => UploadedFile pairs.
     */
    public function allFiles(): array
    {
        $files = [];
        foreach ($_FILES as $key => $file) {
            if (is_array($file)) {
                $files[$key] = new UploadedFile($file);
            }
        }

        return $files;
    }

    public function setParams(array $params): void
    {
        $this->params = $params;
    }

    public function param(string $key, mixed $default = null): mixed
    {
        return $this->params[$key] ?? $default;
    }

    public function setSession(Session $session): void
    {
        $this->session = $session;
    }

    public function session(): ?Session
    {
        return $this->session;
    }

    public function csrfToken(): string
    {
        return $this->session?->token() ?? '';
    }

    /**
     * Get auth manager.
     */
    public function auth(): \Mova\Auth\AuthManager
    {
        return app('auth');
    }

    /**
     * Get current authenticated user.
     */
    public function user(): mixed
    {
        return $this->auth()?->user();
    }

    public function validate(array $rules): array
    {
        // Merge uploaded files so `file` / `mimes` rules can validate them
        // and controllers receive UploadedFile instances from validated().
        $validator = new Validator(array_merge($this->all(), $this->allFiles()), $rules);

        if ($validator->fails()) {
            $this->errors = $validator->errors();

            if ($this->session) {
                $this->session->setOldInput($this->all());
                $this->session->flash('_errors', $this->errors);
            }

            throw new ValidationException($validator);
        }

        return $validator->validated();
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
