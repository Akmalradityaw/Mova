<?php

namespace Mova\Exceptions;

use Mova\Http\Request;
use Mova\Http\Response;
use Mova\Support\Log\Logger;
use Mova\Validation\ValidationException;

class Handler
{
    protected Logger $logger;

    public function __construct()
    {
        $logPath = app()->storagePath('logs');
        $this->logger = new Logger($logPath);
    }

    /**
     * Render exception sebagai HTTP Response.
     */
    public function render(Request $request, \Throwable $e): Response
    {
        // Log error
        $this->logger->error($e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'uri' => $request->uri(),
            'method' => $request->method(),
        ]);

        // ValidationException → redirect back with errors
        if ($e instanceof ValidationException) {
            if ($request->session()) {
                $request->session()->flash('_errors', $e->errors());
                $request->session()->setOldInput($request->all());
            }
            return Response::back();
        }

        // HttpException → render according to status
        if ($e instanceof HttpException) {
            return $this->renderHttpException($e);
        }

        // Production: do not show stack trace
        if (env('APP_ENV') === 'production' || !env('APP_DEBUG', false)) {
            return Response::abort(500, 'Server Error');
        }

        // Development: show details
        $trace = $e->getTraceAsString();
        return Response::make(
            "<h1>500 Internal Server Error</h1><h2>{$e->getMessage()}</h2><pre>{$trace}</pre>",
            500
        );
    }

    /**
     * Render HTTP exception with the error page.
     */
    protected function renderHttpException(HttpException $e): Response
    {
        $code = $e->getStatusCode();
        $message = $e->getMessage();

        $body = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$code} — MOVA Framework</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        emerald: { DEFAULT: '#10B981', light: '#34D399' },
                        slate: { DEFAULT: '#1E293B', light: '#334155', dark: '#0F172A' },
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-slate-dark min-h-screen flex items-center justify-center p-4">
    <div class="text-center">
        <div class="text-8xl font-extrabold text-emerald/20 mb-4">{$code}</div>
        <h1 class="text-2xl font-bold text-white mb-2">{$message}</h1>
        <p class="text-slate-400 mb-6">An error occurred while processing your request.</p>
        <a href="/" class="inline-flex px-5 py-2.5 bg-emerald text-white font-medium rounded-xl hover:bg-emerald/80 transition-colors">
            ← Back to Home
        </a>
    </div>
</body>
</html>
HTML;

        return Response::make($body, $code);
    }
}