<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'mobile.customer' => \App\Http\Middleware\EnsureMobileCustomer::class,
        ]);
        $middleware->web(append: [
            \App\Http\Middleware\SetUserLocationMiddleware::class,
            \App\Http\Middleware\SetLocaleMiddleware::class,
            \App\Http\Middleware\UpdateUserLastSeen::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Lỗi hệ thống nghiêm trọng → cảnh báo Telegram (đã gom nhóm & giới hạn tần suất). Vẫn ghi log như bình thường.
        $exceptions->report(function (Throwable $e) {
            if (! config('telegram.report_exceptions') || $e instanceof \App\Services\Telegram\TelegramApiException) {
                return;
            }

            try {
                app(\App\Services\Telegram\TelegramNotificationService::class)->send(
                    app(\App\Services\Telegram\Messages\SystemMessages::class)->exception($e, app()->runningInConsole() ? null : request()->path())
                );
            } catch (Throwable) {
                // Không để việc cảnh báo che mất lỗi gốc
            }
        });
    })->create();
