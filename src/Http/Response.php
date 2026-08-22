<?php

namespace Mova\Http;

class Response
{
    protected string $content;
    protected int $statusCode;
    protected array $headers;

    public function __construct(string $content = '', int $statusCode = 200, array $headers = [])
    {
        $this->content = $content;
        $this->statusCode = $statusCode;
        $this->headers = $headers;
    }

    public function send(): void
    {
        http_response_code($this->statusCode);

        foreach ($this->headers as $key => $value) {
            header("{$key}: {$value}");
        }

        echo $this->content;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }

    public static function make(string $content = '', int $statusCode = 200): self
    {
        return new static($content, $statusCode);
    }

    public static function json(array $data, int $statusCode = 200): self
    {
        return new static(
            json_encode($data),
            $statusCode,
            ['Content-Type' => 'application/json']
        );
    }

    public static function notFound(): self
    {
        return new static('<h1>404 Not Found</h1>', 404);
    }

    public static function abort(int $code, string $message = ''): self
    {
        $messages = [
            401 => 'Unauthorized',
            403 => 'Forbidden',
            404 => 'Not Found',
            405 => 'Method Not Allowed',
            419 => 'Page Expired',
            422 => 'Unprocessable Entity',
            500 => 'Internal Server Error',
        ];

        $body = $message ?: ($messages[$code] ?? 'Error');

        return new static("<h1>{$code} {$body}</h1>", $code);
    }

    public static function redirect(string $url, int $status = 302): self
    {
        return new static('', $status, ['Location' => $url]);
    }

    public static function back(): self
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '/';

        return static::redirect($referer);
    }

    public static function view(string $name, array $data = [], int $status = 200): self
    {
        $content = view($name, $data);

        return new static($content, $status);
    }

    public function withInput(): self
    {
        return $this;
    }

    public function withErrors(array $errors): self
    {
        return $this;
    }
}
