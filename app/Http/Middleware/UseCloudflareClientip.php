<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Di belakang Cloudflare Tunnel, cloudflared berjalan di server yang sama sehingga koneksi tampak berasal
 * dari 127.0.0.1. Cloudflare mengirim IP asli pengunjung di header CF-Connecting-IP; header itu hanya dipercaya
 * bila koneksi benar-benar datang dari loopback (cloudflared), supaya tidak bisa dipalsukan dari luar.
 * IP asli diteruskan lewat X-Forwarded-For agar `$request->ip()` (batas login/daftar/pesanan) memakai IP pengunjung
 * dan pembacaan skema HTTPS dari proxy tepercaya tetap berjalan seperti biasa.
 * Aktif hanya bila CLOUDFLARE_TUNNEL=true.
 */
class UseCloudflareClientIp
{
      public function handle(Request $request, Closure $next): Response
      {
            if (config('warung.cloudflare_tunnel')) {
                  $remote = (string) $request->server->get('REMOTE_ADDR', '');
                  $clientIp = (string) $request->headers->get('CF-Connecting-IP', '');

                  if (
                        $clientIp !== ''
                        && filter_var($clientIp, FILTER_VALIDATE_IP)
                        && IpUtils::checkIp($remote, ['127.0.0.0/8', '::1'])
                  ) {
                        $request->headers->set('X-Forwarded-For', $clientIp);
                  }
            }

            return $next($request);
      }
}