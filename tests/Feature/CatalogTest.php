<?php

namespace Tests\Feature;

use App\Livewire\Admin\ProductManager;
use App\Livewire\Catalog;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\ProductSavingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogTest extends TestCase
{
      use RefreshDatabase;

      private Category $food;
      private Category $drink;

      protected function setUp(): void
      {
            parent::setUp();
            Cache::flush();
            $this->food = Category::create(['name' => 'Sembako Pokok', 'slug' => 'sembako', 'icon' => '🌾', 'sort_order' => 1]);
            $this->drink = Category::create(['name' => 'Minuman', 'slug' => 'minuman', 'icon' => '☕', 'sort_order' => 2]);
      }

      /** @param array<int, array{0:string,1:int,2:int}> $units [nama, konversi, harga] */
      private function product(string $name, Category $cat, array $units, array $attrs = []): Product
      {
            $product = Product::create(array_merge([
                  'category_id' => $cat->id,
                  'name' => $name,
                  'slug' => \Illuminate\Support\Str::slug($name) . '-' . random_int(100, 999999),
                  'base_unit' => 'pcs',
                  'stock_qty' => 100,
                  'min_stock_alert' => 5,
                  'is_active' => true,
            ], $attrs));

            foreach ($units as $i => [$unitName, $conv, $price]) {
                  $product->units()->create(['unit_name' => $unitName, 'conversion_qty' => $conv, 'price' => $price, 'is_default' => $i === 0]);
            }

            return $product;
      }

      public function test_catalog_page_lists_active_products_only_and_old_url_redirects(): void
      {
            $this->product('Telur Segar', $this->food, [['1 Kg', 1, 28000]]);
            $this->product('Produk Disembunyikan', $this->food, [['1 Pcs', 1, 1000]], ['is_active' => false]);

            $this->get('/produk')->assertOk()->assertSee('Telur Segar')->assertDontSee('Produk Disembunyikan');
            $this->get('/katalog')->assertRedirect('/produk');
            $this->get('/')->assertOk()->assertSee('Lihat Semua Produk');
      }

      public function test_search_matches_name_keywords_and_category_with_all_words(): void
      {
            $this->product('Indomie Goreng', $this->food, [['1 Bungkus', 1, 3500]], ['search_keywords' => 'indomi mie instan']);
            $this->product('Beras Pulen', $this->food, [['1 Kg', 1, 14500]]);
            $this->product('Kopi Hitam', $this->drink, [['1 Saset', 1, 2000]]);

            Livewire::test(Catalog::class)->set('search', 'indomi')->assertSee('Indomie Goreng')->assertDontSee('Beras Pulen');
            Livewire::test(Catalog::class)->set('search', 'mie instan')->assertSee('Indomie Goreng')->assertDontSee('Kopi Hitam');
            Livewire::test(Catalog::class)->set('search', 'minuman')->assertSee('Kopi Hitam')->assertDontSee('Beras Pulen');
            Livewire::test(Catalog::class)->set('search', 'indomi beras')->assertDontSee('Indomie Goreng')->assertDontSee('Beras Pulen');
      }

      public function test_search_treats_like_wildcards_as_plain_text(): void
      {
            $this->product('Beras Pulen', $this->food, [['1 Kg', 1, 14500]]);
            $this->product('Diskon 50% Sabun', $this->food, [['1 Pcs', 1, 5000]]);

            Livewire::test(Catalog::class)->set('search', '%')->assertSee('Diskon 50% Sabun')->assertDontSee('Beras Pulen');
            Livewire::test(Catalog::class)->set('search', '_')->assertDontSee('Beras Pulen')->assertDontSee('Diskon 50% Sabun');
      }

      public function test_filters_category_price_stock_and_url_params(): void
      {
            $this->product('Beras Pulen', $this->food, [['1 Kg', 1, 14500]]);
            $this->product('Permen Murah', $this->food, [['1 Pcs', 1, 500]]);
            $this->product('Kopi Habis', $this->drink, [['1 Saset', 1, 2000]], ['stock_qty' => 0]);

            Livewire::test(Catalog::class)->set('category', 'minuman')->assertSee('Kopi Habis')->assertDontSee('Beras Pulen');
            Livewire::test(Catalog::class)->set('maxPrice', '5000')->assertSee('Permen Murah')->assertSee('Kopi Habis')->assertDontSee('Beras Pulen');
            Livewire::test(Catalog::class)->set('stock', 'tersedia')->assertSee('Beras Pulen')->assertDontSee('Kopi Habis');

            $this->get('/produk?kategori=minuman&stok=tersedia')->assertOk()->assertDontSee('Kopi Habis');
            // Nilai URL sembarangan tidak membuat halaman error
            $this->get('/produk?urut=hack&harga_maks=abc&hemat=zzz&stok=x&kategori=../etc')->assertOk()->assertSee('Beras Pulen');
      }

      public function test_sorting_orders_by_sales_and_price_with_sold_out_last(): void
      {
            $this->product('Aaa Murah', $this->food, [['1 Pcs', 1, 1000]], ['sold_count' => 1]);
            $this->product('Bbb Laris', $this->food, [['1 Pcs', 1, 9000]], ['sold_count' => 50]);
            $this->product('Ccc Habis Laris', $this->food, [['1 Pcs', 1, 500]], ['sold_count' => 99, 'stock_qty' => 0]);

            Livewire::test(Catalog::class)->set('sort', 'terlaris')->assertSeeInOrder(['Bbb Laris', 'Aaa Murah', 'Ccc Habis Laris']);
            Livewire::test(Catalog::class)->set('sort', 'termurah')->assertSeeInOrder(['Aaa Murah', 'Bbb Laris', 'Ccc Habis Laris']);
            Livewire::test(Catalog::class)->set('sort', 'termahal')->assertSeeInOrder(['Bbb Laris', 'Aaa Murah', 'Ccc Habis Laris']);
      }

      public function test_load_more_shows_batches_of_eighteen(): void
      {
            for ($i = 1; $i <= 25; $i++) {
                  $this->product(sprintf('Barang %02d', $i), $this->food, [['1 Pcs', 1, 1000 + $i]]);
            }

            $component = Livewire::test(Catalog::class);
            $component->assertSee('Barang 18')->assertDontSee('Barang 19')->assertSee('Muat lebih banyak');
            $component->call('loadMore')->assertSee('Barang 25')->assertDontSee('Muat lebih banyak');
      }

      public function test_saving_filter_only_includes_real_savings(): void
      {
            // 5 Kg Rp70.000 vs 5 x Rp14.500 = Rp72.500: hemat Rp2.500
            $real = $this->product('Beras Hemat', $this->food, [['1 Kg', 1000, 14500], ['5 Kg', 5000, 70000]]);
            // Kemasan besar sama mahal atau lebih mahal per satuan: tidak boleh disebut hemat
            $this->product('Gula Tidak Hemat', $this->food, [['1 Kg', 1000, 16000], ['5 Kg', 5000, 80000]]);
            $this->product('Teh Mahal Banyak', $this->drink, [['1 Pcs', 1, 3000], ['1 Dus', 10, 35000]]);
            $this->product('Air Satu Satuan', $this->drink, [['1 Botol', 1, 3000]]);

            Livewire::test(Catalog::class)->set('saving', '1')
                  ->assertSee('Beras Hemat')
                  ->assertDontSee('Gula Tidak Hemat')
                  ->assertDontSee('Teh Mahal Banyak')
                  ->assertDontSee('Air Satu Satuan');

            $best = app(ProductSavingsService::class)->bestFor($real->units);
            $this->assertSame(2500, $best['saving']);
            $this->assertSame(5, $best['multiple']);
            $this->assertSame('5 Kg', $best['unit']->unit_name);
      }

      public function test_savings_service_never_reports_negative_or_fake_savings(): void
      {
            $svc = app(ProductSavingsService::class);
            $u = fn(string $n, int $c, int $p) => (object) ['unit_name' => $n, 'conversion_qty' => $c, 'price' => $p];

            $this->assertNull($svc->bestFor(collect([$u('1 Pcs', 1, 3000)])));
            $this->assertNull($svc->bestFor(collect([$u('1 Pcs', 1, 3000), $u('10 Pcs', 10, 30000)])));
            $this->assertNull($svc->bestFor(collect([$u('1 Pcs', 1, 3000), $u('10 Pcs', 10, 31000)])));

            $ok = $svc->bestFor(collect([$u('1 Pcs', 1, 2000), $u('1 Renceng (10 Pcs)', 10, 18000)]));
            $this->assertSame(2000, $ok['saving']);
            $this->assertSame(10, $ok['percent']);

            // Bukan kelipatan pas: tidak ada nominal hemat, hanya persen dari harga per satuan dasar
            $odd = $svc->bestFor(collect([$u('250 g', 250, 7500), $u('700 g', 700, 18000)]));
            $this->assertNull($odd['saving']);
            $this->assertSame(14, $odd['percent']);
      }

      public function test_admin_can_save_search_keywords_on_a_product(): void
      {
            $admin = User::create(['name' => 'Admin', 'phone' => '081355550009', 'password' => 'Rahasia-Panjang-123', 'role' => 'admin']);
            $product = $this->product('Pasta Gigi', $this->food, [['1 Pcs', 1, 9000]]);

            Livewire::actingAs($admin)->test(ProductManager::class)
                  ->call('openEditModal', $product->id)
                  ->set('search_keywords', "  odol   pepsodent  ")
                  ->call('saveProduct')
                  ->assertHasNoErrors();

            $this->assertSame('odol pepsodent', $product->fresh()->search_keywords);
            Livewire::test(Catalog::class)->set('search', 'odol')->assertSee('Pasta Gigi');
      }

      public function test_active_filters_are_shown_as_removable_markers(): void
      {
            $this->get('/produk?urut=terlaris&stok=tersedia')->assertOk()
                  ->assertSee('Lepas filter Paling laris')
                  ->assertSee('Lepas filter Stok tersedia')
                  ->assertSee('Reset filter');
      }

      public function test_no_markers_without_filters(): void
      {
            $this->get('/produk')->assertOk()->assertDontSee('Lepas filter')->assertSee('Filter');
      }

      public function test_product_form_category_picker_is_custom_and_sets_the_property(): void
      {
            $admin = User::create(['name' => 'Admin', 'phone' => '081355550010', 'password' => 'Rahasia-Panjang-123', 'role' => 'admin']);
            $this->product('Pasta Gigi', $this->food, [['1 Pcs', 1, 9000]]);

            $component = Livewire::actingAs($admin)->test(ProductManager::class)->call('openCreateModal');

            $component->assertDontSeeHtml('<select')
                  ->assertSeeHtml('aria-label="Pilih kategori"')
                  ->set('category_id', $this->food->id)
                  ->assertSet('category_id', $this->food->id);
      }

      public function test_filter_row_uses_friendly_label_and_no_stiff_wording(): void
      {
            $this->get('/produk')->assertOk()->assertSee('Filter barang')->assertDontSee('Penyaring');
      }

      public function test_product_detail_back_goes_to_product_list_and_floating_cart_bar_is_gone(): void
      {
            $product = $this->product('Gula Pasir', $this->food, [['1 Kg', 10, 16000]]);

            $this->get('/produk/' . $product->slug)->assertOk()
                  ->assertSeeHtml('href="' . route('products.index') . '"')
                  ->assertDontSee('barang di keranjang')
                  ->assertDontSeeHtml('cart-bar');
            $this->get('/')->assertOk()->assertDontSeeHtml('cart-bar');
      }
}
