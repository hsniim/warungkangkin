<?php

namespace App\Services;

use App\Models\Banner;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Banner bergulir Beranda. Sumber utama: tabel banners (diatur dari panel admin).
 * Cadangan bila tabel kosong: config/warung.php ('banners') dengan gambar di public/banners.
 * Entri yang tidak valid (berkas tidak ada, tautan tidak aman, di luar jadwal) dilewati diam-diam
 * agar kesalahan penulisan konfigurasi tidak pernah merusak Beranda.
 */
class BannerService
{
      public const MAX = 6;

      /**
       * @return array<int, array{src: string, alt: string, href: ?string}>
       */
      public function active(): array
      {
            $fromDatabase = $this->fromDatabase();

            return $fromDatabase !== [] ? $fromDatabase : $this->fromConfig();
      }

      /** Hapus cache setelah admin mengubah banner. */
      public static function forget(): void
      {
            Cache::forget('home_banners');
      }

      /**
       * Disimpan 5 menit; hanya berisi data tampilan, jadi tidak ada harga/stok yang basi.
       *
       * @return array<int, array{src: string, alt: string, href: ?string}>
       */
      private function fromDatabase(): array
      {
            return Cache::remember('home_banners', 300, function () {
                  $today = Carbon::today();

                  return Banner::query()
                        ->where('is_active', true)
                        ->where(fn($q) => $q->whereNull('starts_on')->orWhere('starts_on', '<=', $today->toDateString()))
                        ->where(fn($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', $today->toDateString()))
                        ->orderBy('sort_order')->orderBy('id')
                        ->limit(self::MAX)
                        ->get()
                        ->map(fn(Banner $b) => [
                              'src' => '/storage/' . ltrim($b->image_path, '/'),
                              'alt' => $b->alt,
                              'href' => $this->safeLink($b->href),
                        ])
                        ->all();
            });
      }

      /** @return array<int, array{src: string, alt: string, href: ?string}> */
      private function fromConfig(): array
      {
            $today = Carbon::today();
            $banners = [];

            foreach ((array) config('warung.banners', []) as $item) {
                  if (! is_array($item) || count($banners) >= self::MAX) {
                        continue;
                  }

                  $image = is_string($item['image'] ?? null) ? ltrim($item['image'], '/') : '';

                  // Hanya berkas di dalam folder banners, tanpa naik direktori
                  if (! preg_match('#^banners/[A-Za-z0-9._-]+\.(webp|jpe?g|png|avif)$#i', $image)) {
                        continue;
                  }

                  $path = public_path($image);
                  if (! is_file($path)) {
                        continue;
                  }

                  if (! $this->withinSchedule($item, $today)) {
                        continue;
                  }

                  $banners[] = [
                        'src' => asset($image) . '?v=' . filemtime($path),
                        'alt' => mb_substr(trim((string) ($item['alt'] ?? 'Promo Warung Kangkin')), 0, 120),
                        'href' => $this->safeLink($item['href'] ?? null),
                  ];
            }

            return $banners;
      }

      /** Tautan hanya boleh berupa jalur internal ("/produk") atau https. */
      public function safeLink(mixed $href): ?string
      {
            if (! is_string($href) || $href === '') {
                  return null;
            }

            if (preg_match('#^/(?!/)[^\s]*$#', $href) || preg_match('#^https://[^\s]+$#i', $href)) {
                  return $href;
            }

            return null;
      }

      private function withinSchedule(array $item, Carbon $today): bool
      {
            try {
                  if (! empty($item['starts']) && $today->lt(Carbon::parse($item['starts'])->startOfDay())) {
                        return false;
                  }
                  if (! empty($item['ends']) && $today->gt(Carbon::parse($item['ends'])->startOfDay())) {
                        return false;
                  }
            } catch (\Throwable) {
                  return false;
            }

            return true;
      }
}