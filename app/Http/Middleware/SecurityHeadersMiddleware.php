<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
      public function handle(Request $request, Closure $next): Response
      {
            /** @var Response $response */
            $response = $next($request);

            $response->headers->set('Referrer-Policy', 'same-origin');
            $response->headers->set('X-Content-Type-Options', 'nosniff');
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
            $response->headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');

            // HSTS hanya bila diakses lewat HTTPS di produksi (jangan aktif di localhost / HTTP)
            if ($request->isSecure() && app()->isProduction()) {
                  $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
            }

            if (! $response->headers->has('Content-Security-Policy-Report-Only')) {
                  $csp = implode('; ', [
                        "default-src 'self'",
                        "script-src 'self' 'unsafe-inline' 'unsafe-eval'",
                        "style-src 'self' 'unsafe-inline'",
                        "img-src 'self' data: blob: https:",
                        "font-src 'self' data:",
                        "connect-src 'self' https:",
                        "frame-ancestors 'self'",
                        "base-uri 'self'",
                        "form-action 'self'",
                  ]);

                  $response->headers->set('Content-Security-Policy-Report-Only', $csp);
            }

            return $response;
      }
}