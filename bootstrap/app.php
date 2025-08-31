<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',   // مهم: ربط ملف API
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // تسجيل وسطاء JWT كأسماء مستعارة
        $middleware->alias([
            'jwt.auth'    => \PHPOpenSourceSaver\JWTAuth\Http\Middleware\Authenticate::class,
            'jwt.refresh' => \PHPOpenSourceSaver\JWTAuth\Http\Middleware\RefreshToken::class,
            'security.headers' => \App\Http\Middleware\SecurityHeaders::class,
            'redirect.https'   => \App\Http\Middleware\RedirectToHttps::class,
            'api.rate.limit'   => \App\Http\Middleware\ApiRateLimit::class,
        ]);

        // أضف الوسيطين إلى طبقة الويب وطبقة API (يمكن تعديل ذلك حسب الحاجة)
        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\RedirectToHttps::class,
        ]);

        $middleware->api(append: [
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\RedirectToHttps::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
