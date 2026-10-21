<?php

use App\Jobs\SendTelegramAlertJob;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Exempt Telegram webhook from CSRF verification
        $middleware->validateCsrfTokens(except: [
            'api/telegram/webhook',
            'api/telegram/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Report critical exceptions & system errors to Telegram Admin Chat
        $exceptions->report(function (Throwable $e) {
            // Skip benign 404, auth or validation errors
            if ($e instanceof NotFoundHttpException || 
                $e instanceof ValidationException || 
                $e instanceof AuthenticationException) {
                return;
            }

            if (config('telegram.alerts_enabled', true) && config('telegram.bot_token') && config('telegram.admin_chat_id')) {
                try {
                    SendTelegramAlertJob::dispatch(
                        alertType: 'system_error',
                        title: 'Ngoại lệ chưa xử lý: ' . class_basename($e),
                        details: "<b>Nội dung:</b> " . htmlspecialchars(substr($e->getMessage(), 0, 500)),
                        extra: [
                            'File' => $e->getFile() . ':' . $e->getLine(),
                            'URL' => request()?->fullUrl() ?? 'CLI / Console',
                            'Method' => request()?->method() ?? 'N/A',
                            'Client_IP' => request()?->ip() ?? '127.0.0.1',
                        ]
                    );
                } catch (Throwable) {
                    // Suppress failure to prevent recursion
                }
            }
        });
    })->create();
