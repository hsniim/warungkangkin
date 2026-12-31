<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\SecurityHeadersMiddleware;
use App\Http\Middleware\UseCloudflareClientIp;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Proxy tepercaya dibaca otomatis oleh framework dari config/trustedproxy.php (TRUSTED_PROXIES),
        // sehingga tetap berlaku setelah `php artisan config:cache`.

        // IP asli pengunjung di belakang Cloudflare Tunnel (aktif bila CLOUDFLARE_TUNNEL=true)
        $middleware->prepend(UseCloudflareClientIp::class);

        // Webhook WhatsApp dipanggil server Meta/WAHA, tanpa token CSRF. Keamanannya lewat tanda tangan HMAC.
        $middleware->preventRequestForgery(except: ['webhooks/whatsapp']);

        $middleware->web(append: [
            SecurityHeadersMiddleware::class,
        ]);

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();