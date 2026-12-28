<?php

namespace Tests\Feature;

use App\Livewire\Admin\ProductManager;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class ProductPhotosTest extends TestCase
{
      use RefreshDatabase;

      private Category $cat;

      protected function setUp(): void
      {
            parent::setUp();
            Storage::fake('public');
            Cache::flush();
            $this->cat = Category::create(['name' => 'Sembako', 'slug' => 'sembako', 'icon' => '🌾', 'sort_order' => 1]);
      }

      private function admin(): User
      {
            return User::create(['name' => 'Admin', 'phone' => '081355550801', 'password' => 'Rahasia-Panjang-123', 'role' => 'admin']);
      }

      private function product(array $attrs = []): Product
      {
            $p = Product::create(array_merge([
                  'category_id' => $this->cat->id,
                  'name' => 'Mie Uji',
                  'slug' => 'mie-uji',
                  'base_unit' => 'pcs',
                  'stock_qty' => 10,
                  'min_stock_alert' => 5,
                  'is_active' => true,
            ], $attrs));
            $p->units()->create(['unit_name' => '1 Pcs', 'conversion_qty' => 1, 'price' => 3500, 'is_default' => true]);

            return $p;
      }

      private function fakeFiles(array $paths): array
      {
            foreach ($paths as $path) {
                  Storage::disk('public')->put($path, 'x');
            }

            return $paths;
      }

      public function test_gallery_paths_keep_order_dedupe_and_cap_at_three(): void
      {
            $p = new Product(['image_path' => 'products/a.jpg', 'extra_images' => ['products/b.jpg', 'products/a.jpg', 'products/c.jpg', 'products/d.jpg']]);
            $this->assertSame(['products/a.jpg', 'products/b.jpg', 'products/c.jpg'], $p->galleryPaths());

            $this->assertSame([], (new Product)->galleryPaths());
            $this->assertSame(['products/a.jpg'], (new Product(['image_path' => 'products/a.jpg']))->galleryPaths());
      }

      public function test_admin_can_add_three_photos_and_the_fourth_is_refused(): void
      {
            $test = Livewire::actingAs($this->admin())->test(ProductManager::class)->call('openCreateModal');

            foreach (['a', 'b', 'c'] as $n) {
                  $test->set('photo', UploadedFile::fake()->image("$n.jpg", 800, 800))->assertHasNoErrors();
            }
            $test->assertCount('newPhotos', 3);

            $test->set('photo', UploadedFile::fake()->image('d.jpg', 800, 800))
                  ->assertHasErrors('photo')
                  ->assertCount('newPhotos', 3);
      }

      public function test_saving_stores_first_as_cover_and_others_as_extra(): void
      {
            Livewire::actingAs($this->admin())->test(ProductManager::class)
                  ->call('openCreateModal')
                  ->set('category_id', $this->cat->id)
                  ->set('name', 'Kopi Tiga Foto')
                  ->set('base_unit', 'pcs')
                  ->set('units.0.unit_name', '1 Pcs')
                  ->set('units.0.price', 3000)
                  ->set('photo', UploadedFile::fake()->image('a.jpg', 900, 900))
                  ->set('photo', UploadedFile::fake()->image('b.png', 900, 900))
                  ->set('photo', UploadedFile::fake()->image('c.webp', 900, 900))
                  ->call('saveProduct')
                  ->assertHasNoErrors();

            $product = Product::where('name', 'Kopi Tiga Foto')->firstOrFail();
            $paths = $product->galleryPaths();

            $this->assertCount(3, $paths);
            $this->assertSame($paths[0], $product->image_path);
            $this->assertCount(2, $product->extra_images);
            foreach ($paths as $path) {
                  $this->assertStringEndsWith('.jpg', $path);
                  Storage::disk('public')->assertExists($path);
            }
      }

      public function test_removing_a_saved_photo_deletes_the_file_and_promotes_the_next_one(): void
      {
            [$a, $b, $c] = $this->fakeFiles(['products/a.jpg', 'products/b.jpg', 'products/c.jpg']);
            $product = $this->product(['image_path' => $a, 'extra_images' => [$b, $c]]);

            Livewire::actingAs($this->admin())->test(ProductManager::class)
                  ->call('openEditModal', $product->id)
                  ->assertSet('savedImages', [$a, $b, $c])
                  ->call('removeSavedImage', 0)
                  ->assertSet('savedImages', [$b, $c])
                  ->call('saveProduct')
                  ->assertHasNoErrors();

            $product->refresh();
            $this->assertSame($b, $product->image_path);
            $this->assertSame([$c], $product->extra_images);
            Storage::disk('public')->assertMissing($a);
            Storage::disk('public')->assertExists($b);
            Storage::disk('public')->assertExists($c);
      }

      public function test_editing_without_photo_changes_keeps_every_file(): void
      {
            [$a, $b] = $this->fakeFiles(['products/a.jpg', 'products/b.jpg']);
            $product = $this->product(['image_path' => $a, 'extra_images' => [$b]]);

            Livewire::actingAs($this->admin())->test(ProductManager::class)
                  ->call('openEditModal', $product->id)
                  ->set('name', 'Mie Uji Baru')
                  ->call('saveProduct')
                  ->assertHasNoErrors();

            $product->refresh();
            $this->assertSame([$a, $b], $product->galleryPaths());
            Storage::disk('public')->assertExists($a);
            Storage::disk('public')->assertExists($b);
      }

      public function test_cannot_exceed_three_by_adding_to_saved_photos(): void
      {
            [$a, $b, $c] = $this->fakeFiles(['products/a.jpg', 'products/b.jpg', 'products/c.jpg']);
            $product = $this->product(['image_path' => $a, 'extra_images' => [$b, $c]]);

            Livewire::actingAs($this->admin())->test(ProductManager::class)
                  ->call('openEditModal', $product->id)
                  ->set('photo', UploadedFile::fake()->image('d.jpg', 800, 800))
                  ->assertHasErrors('photo')
                  ->assertCount('newPhotos', 0);
      }

      public function test_non_image_and_wrong_format_are_refused(): void
      {
            Livewire::actingAs($this->admin())->test(ProductManager::class)
                  ->call('openCreateModal')
                  ->set('photo', UploadedFile::fake()->create('virus.pdf', 100, 'application/pdf'))
                  ->assertHasErrors('photo')
                  ->assertCount('newPhotos', 0);
      }

      public function test_saved_images_cannot_be_tampered_with_from_the_browser(): void
      {
            $product = $this->product();

            $this->expectException(CannotUpdateLockedPropertyException::class);

            Livewire::actingAs($this->admin())->test(ProductManager::class)
                  ->call('openEditModal', $product->id)
                  ->set('savedImages', ['../../.env']);
      }

      public function test_form_shows_photo_tips(): void
      {
            Livewire::actingAs($this->admin())->test(ProductManager::class)
                  ->call('openCreateModal')
                  ->assertSee('Foto Produk (maks. 3)')
                  ->assertSee('Saran foto agar tampil rapi')
                  ->assertSee('1024 × 1024')
                  ->assertSee('JPG, PNG, atau WebP')
                  ->assertSee('maksimal 2 MB');
      }

      public function test_detail_page_with_several_photos_has_swipe_gallery_without_eye_button(): void
      {
            [$a, $b, $c] = $this->fakeFiles(['products/a.jpg', 'products/b.jpg', 'products/c.jpg']);
            $product = $this->product(['image_path' => $a, 'extra_images' => [$b, $c]]);

            $html = $this->get('/produk/' . $product->slug)->assertOk()->getContent();

            $this->assertStringContainsString('snap-x', $html);
            $this->assertStringContainsString('1/3', $html);
            $this->assertSame(3, substr_count($html, 'data-zoom-index='));
            $this->assertStringContainsString('/storage/products/b.jpg', $html);
            // tombol mata sudah dihapus
            $this->assertStringNotContainsString('M2.500 12S6 5.500 12 5.500', $html);
      }

      public function test_detail_page_with_single_photo_has_no_slider_or_counter(): void
      {
            [$a] = $this->fakeFiles(['products/a.jpg']);
            $product = $this->product(['image_path' => $a]);

            $html = $this->get('/produk/' . $product->slug)->assertOk()->getContent();

            $this->assertStringNotContainsString('snap-x', $html);
            $this->assertStringNotContainsString('data-zoom-index=', $html);
            $this->assertStringContainsString('data-zoom', $html);
            $this->assertStringNotContainsString('M2.500 12S6 5.500 12 5.500', $html);
      }

      public function test_detail_page_without_photo_shows_category_icon(): void
      {
            $product = $this->product();

            $this->get('/produk/' . $product->slug)->assertOk()->assertSee('🌾')->assertDontSee('data-zoom', false);
      }
}