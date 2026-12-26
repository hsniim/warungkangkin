<?php

namespace Tests\Feature;

use App\Services\BannerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BannerTest extends TestCase
{
      use RefreshDatabase;

      /** @var array<int, string> */
      private array $created = [];

      protected function tearDown(): void
      {
            foreach ($this->created as $file) {
                  @unlink($file);
            }
            parent::tearDown();
      }

      private function image(string $name): string
      {
            $dir = public_path('banners');
            if (! is_dir($dir)) {
                  mkdir($dir, 0755, true);
            }
            $file = $dir . '/' . $name;
            file_put_contents($file, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
            $this->created[] = $file;

            return 'banners/' . $name;
      }

      public function test_valid_banners_render_with_safe_links_and_slide_controls(): void
      {
            $a = $this->image('uji-a.png');
            $b = $this->image('uji-b.png');
            config(['warung.banners' => [
                  ['image' => $a, 'alt' => 'Promo A', 'href' => '/produk?hemat=1'],
                  ['image' => $b, 'alt' => 'Promo B'],
            ]]);

            $this->get('/')->assertOk()
                  ->assertSee('Promo A')->assertSee('Promo B')
                  ->assertSee('href="/produk?hemat=1"', false)
                  ->assertSee('Tampilkan banner 2');
      }

      public function test_invalid_entries_are_skipped(): void
      {
            $ok = $this->image('uji-ok.png');
            config(['warung.banners' => [
                  ['image' => '../.env'],
                  ['image' => 'banners/../../.env'],
                  ['image' => 'banners/tidak-ada.png'],
                  ['image' => 'storage/uji.png'],
                  'bukan-array',
                  ['image' => $ok, 'alt' => 'Sah', 'href' => 'javascript:alert(1)'],
                  ['image' => $ok, 'alt' => 'Protokol relatif', 'href' => '//evil.example'],
            ]]);

            $list = app(BannerService::class)->active();

            $this->assertCount(2, $list);
            $this->assertNull($list[0]['href']);
            $this->assertNull($list[1]['href']);
      }

      public function test_schedule_and_maximum_are_respected(): void
      {
            $img = $this->image('uji-jadwal.png');
            $items = [
                  ['image' => $img, 'alt' => 'Belum tayang', 'starts' => now()->addDays(2)->toDateString()],
                  ['image' => $img, 'alt' => 'Sudah lewat', 'ends' => now()->subDays(2)->toDateString()],
                  ['image' => $img, 'alt' => 'Tayang', 'starts' => now()->toDateString(), 'ends' => now()->toDateString()],
            ];
            config(['warung.banners' => $items]);
            $list = app(BannerService::class)->active();
            $this->assertCount(1, $list);
            $this->assertSame('Tayang', $list[0]['alt']);

            config(['warung.banners' => array_fill(0, 10, ['image' => $img])]);
            $this->assertCount(BannerService::MAX, app(BannerService::class)->active());
      }

      public function test_placeholder_only_outside_production(): void
      {
            config(['warung.banners' => []]);
            $this->get('/')->assertOk()->assertSee('Tempat banner promo');

            $this->app['env'] = 'production';
            $this->get('/')->assertOk()->assertDontSee('Tempat banner promo');
      }
}