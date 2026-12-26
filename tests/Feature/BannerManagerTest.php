<?php

namespace Tests\Feature;

use App\Livewire\Admin\BannerManager;
use App\Models\Banner;
use App\Models\User;
use App\Services\BannerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class BannerManagerTest extends TestCase
{
      use RefreshDatabase;

      private function admin(): User
      {
            return User::create(['name' => 'Admin', 'phone' => '081355550701', 'password' => 'Rahasia-Panjang-123', 'role' => 'admin']);
      }

      private function banner(array $attrs = []): Banner
      {
            return Banner::create(array_merge(['image_path' => 'banners/uji.jpg', 'alt' => 'Promo uji', 'sort_order' => 0, 'is_active' => true], $attrs));
      }

      protected function setUp(): void
      {
            parent::setUp();
            Storage::fake('public');
            Cache::flush();
      }

      public function test_only_admins_can_open_the_banner_page(): void
      {
            $this->get('/admin/banner')->assertRedirect();

            $customer = User::create(['name' => 'Budi', 'phone' => '081355550702', 'password' => 'Rahasia-Panjang-123', 'role' => 'customer']);
            $this->actingAs($customer)->get('/admin/banner')->assertRedirect();

            $this->actingAs($this->admin())->get('/admin/banner')->assertOk()->assertSee('Banner Beranda');
      }

      public function test_admin_can_create_a_banner_with_image(): void
      {
            Livewire::actingAs($this->admin())->test(BannerManager::class)
                  ->call('openCreate')
                  ->set('image', UploadedFile::fake()->image('promo.jpg', 1600, 667))
                  ->set('alt', 'Diskon akhir tahun')
                  ->set('href', '/produk?hemat=1')
                  ->call('save')
                  ->assertHasNoErrors()
                  ->assertSet('showForm', false);

            $banner = Banner::first();
            $this->assertNotNull($banner);
            $this->assertSame('Diskon akhir tahun', $banner->alt);
            Storage::disk('public')->assertExists($banner->image_path);
      }

      public function test_validation_rejects_bad_links_missing_image_and_reversed_dates(): void
      {
            $admin = $this->admin();

            Livewire::actingAs($admin)->test(BannerManager::class)
                  ->call('openCreate')
                  ->set('alt', 'x')
                  ->set('href', 'javascript:alert(1)')
                  ->call('save')
                  ->assertHasErrors(['image' => 'required', 'href' => 'regex']);

            Livewire::actingAs($admin)->test(BannerManager::class)
                  ->call('openCreate')
                  ->set('image', UploadedFile::fake()->image('a.jpg'))
                  ->set('alt', 'x')
                  ->set('href', '//evil.example')
                  ->set('starts_on', '2026-12-30')
                  ->set('ends_on', '2026-12-01')
                  ->call('save')
                  ->assertHasErrors(['href', 'ends_on']);

            $this->assertSame(0, Banner::count());
      }

      public function test_maximum_banner_count_is_enforced(): void
      {
            foreach (range(1, BannerService::MAX) as $i) {
                  $this->banner(['sort_order' => $i]);
            }

            Livewire::actingAs($this->admin())->test(BannerManager::class)
                  ->call('openCreate')
                  ->assertSet('showForm', false)
                  ->assertDispatched('toast');
      }

      public function test_edit_keeps_existing_image_when_no_new_one_is_chosen(): void
      {
            $banner = $this->banner();

            Livewire::actingAs($this->admin())->test(BannerManager::class)
                  ->call('openEdit', $banner->id)
                  ->set('alt', 'Judul baru')
                  ->call('save')
                  ->assertHasNoErrors();

            $this->assertSame('Judul baru', $banner->fresh()->alt);
            $this->assertSame('banners/uji.jpg', $banner->fresh()->image_path);
      }

      public function test_toggle_move_and_delete(): void
      {
            $a = $this->banner(['alt' => 'A', 'sort_order' => 0]);
            $b = $this->banner(['alt' => 'B', 'sort_order' => 1]);
            Storage::disk('public')->put('banners/uji.jpg', 'x');

            $c = Livewire::actingAs($this->admin())->test(BannerManager::class);

            $c->call('toggleActive', $a->id);
            $this->assertFalse($a->fresh()->is_active);

            $c->call('move', $b->id, -1);
            $this->assertSame(['B', 'A'], Banner::orderBy('sort_order')->pluck('alt')->all());

            $c->call('delete', $a->id);
            $this->assertNull(Banner::find($a->id));
      }

      public function test_home_uses_database_banners_with_schedule_and_falls_back_to_config(): void
      {
            $this->banner(['alt' => 'Tayang sekarang']);
            $this->banner(['alt' => 'Sudah lewat', 'ends_on' => now()->subDay()->toDateString(), 'sort_order' => 1]);
            $this->banner(['alt' => 'Dimatikan', 'is_active' => false, 'sort_order' => 2]);
            $this->banner(['alt' => 'Belum mulai', 'starts_on' => now()->addDays(3)->toDateString(), 'sort_order' => 3]);

            $this->get('/')->assertOk()->assertSee('Tayang sekarang')
                  ->assertDontSee('Sudah lewat')->assertDontSee('Dimatikan')->assertDontSee('Belum mulai');

            Banner::query()->delete();
            BannerService::forget();
            config(['warung.banners' => []]);
            $this->assertSame([], app(BannerService::class)->active());
      }

      public function test_changes_invalidate_the_home_cache(): void
      {
            $this->banner(['alt' => 'Lama']);
            $this->get('/')->assertSee('Lama');

            $b = Banner::first();
            Livewire::actingAs($this->admin())->test(BannerManager::class)->call('openEdit', $b->id)->set('alt', 'Baru')->call('save');

            $this->get('/')->assertSee('Baru')->assertDontSee('Lama');
      }
}