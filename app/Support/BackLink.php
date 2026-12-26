<?php

namespace App\Support;

/** Tujuan tombol kembali: halaman sebelumnya di dalam warung ini, atau cadangan bila tidak ada. */
class BackLink
{
      /**
       * Apakah aman kembali lewat riwayat peramban? Tidak aman bila halaman sebelumnya adalah checkout
       * (pesanan sudah dibuat, kembali ke checkout tidak berguna).
       */
      public static function historySafe(): bool
      {
            $previous = url()->previous('');
            if ($previous === '' || parse_url($previous, PHP_URL_HOST) !== request()->getHost()) {
                  return true;
            }

            return ! in_array(rtrim(parse_url($previous, PHP_URL_PATH) ?: '/', '/'), ['/checkout'], true);
      }

      public static function previous(string $fallback): string
      {
            $previous = url()->previous($fallback);
            $host = parse_url($previous, PHP_URL_HOST);
            $path = parse_url($previous, PHP_URL_PATH) ?: '/';

            // Hanya halaman warung sendiri dan bukan halaman ini juga
            if ($host !== request()->getHost() || $path === '/' . ltrim(request()->path(), '/')) {
                  return $fallback;
            }

            return $previous;
      }
}