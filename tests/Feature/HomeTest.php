<?php

namespace Tests\Feature;

use App\Livewire\Catalog;
use App\Models\Category;
use App\Models\Product;
use App\Models\StoreSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class HomeTest extends TestCase
{
      use RefreshDatabase;

      private Category $food;

      protected function setUp(): void
      {
            parent::setUp();
            Cache::flush();
            $this->food = Category::create(['name' => 'Sembako Pokok', 'slug' => 'sembako', 'icon' => '🌾', 'sort_order' => 1]);
      }

      private function product(string $name, array $attrs = [], int $price = 10000, ?Category $cat = null): Product
      {
            $product = Product::create(array_merge([
                  'category_id' => ($cat ?? $this->food)->id,
                  'name' => $name,
                  'slug' => Str::slug($name),
                  'base_unit' => 'pcs',
                  'stock_qty' => 100,
                  'min_stock_alert' => 5,
                  'is_active' => true,
            ], $attrs));
            $product->units()->create(['unit_name' => '1 Pcs', 'conversion_qty' => 1, 'price' => $price, 'is_default' => true]);

            return $product;
      }

      public function test_home_shows_a_small_subset_with_a_link_to_all_products(): void
      {
            for ($i = 1; $i <= 40; $i++) {
                  $this->product(sprintf('Barang %02d', $i));
            }

            $html = $this->get('/')->assertOk()->assertSee('Lihat Semua Produk')->getContent();

            $this->assertLessThanOrEqual(22, substr_count($html, '<article'), 'Beranda tidak boleh memuat seluruh katalog');
            $this->assertStringContainsString(route('products.index', ['urut' => 'terbaru']), $html);
      }

      public function test_new_shop_hides_empty_shelves_and_dead_chips(): void
      {
            $this->product('Beras Pulen', price: 14500);
            $this->product('Gula Pasir', price: 16000);

            $this->get('/')->assertOk()
                  ->assertDontSee('Paling Laris')
                  ->assertDontSee('Baru Masuk')
                  ->assertDontSee('Serba &lt; Rp5.000', false)
                  ->assertDontSee('Hemat beli banyak')
                  ->assertSee('Beras Pulen');

            $this->get('/')->assertDontSee(route('products.index', ['hemat' => 1]), false);
      }

      public function test_bestseller_shelf_and_chips_appear_only_when_backed_by_data(): void
      {
            $this->product('Telur Segar', ['sold_count' => 40], 3000);
            $this->product('Minyak Goreng', ['sold_count' => 25]);
            $this->product('Mie Instan', ['sold_count' => 12], 3500);
            $this->product('Habis Laris', ['sold_count' => 99, 'stock_qty' => 0]);

            $res = $this->get('/')->assertOk()->assertSee('Paling Laris')->assertSeeInOrder(['Telur Segar', 'Minyak Goreng', 'Mie Instan']);
            $res->assertDontSee('Habis Laris')
                  ->assertSee(route('products.index', ['urut' => 'terlaris']), false)
                  ->assertSee('Serba &lt; Rp5.000', false);
      }

      public function test_saving_chip_requires_a_real_saving(): void
      {
            $p = $this->product('Beras Hemat', ['base_unit' => 'g']);
            $p->units()->update(['unit_name' => '1 Kg', 'conversion_qty' => 1000, 'price' => 14500]);
            $p->units()->create(['unit_name' => '5 Kg', 'conversion_qty' => 5000, 'price' => 70000, 'is_default' => false]);

            $this->get('/')->assertSee('Hemat beli banyak');
            $this->assertContains($p->id, app(\App\Services\ProductSavingsService::class)->productIds());
      }

      public function test_a_product_appears_in_only_one_shelf(): void
      {
            for ($i = 1; $i <= 6; $i++) {
                  $this->product("Laris Nomor $i", ['sold_count' => 10 * $i]);
            }

            $html = $this->get('/')->assertOk()->getContent();

            for ($i = 1; $i <= 6; $i++) {
                  $this->assertSame(1, substr_count($html, '/produk/laris-nomor-' . $i . '"'), "Produk $i muncul ganda");
            }
      }

      public function test_cached_ids_never_make_stock_or_price_stale(): void
      {
            $a = $this->product('Telur Segar', ['sold_count' => 9]);
            $this->product('Minyak Goreng', ['sold_count' => 8]);
            $this->product('Mie Instan', ['sold_count' => 7]);

            $this->get('/')->assertOk()->assertDontSee('Stok habis');

            $a->update(['stock_qty' => 0]);
            $a->units()->update(['price' => 12345]);

            $this->get('/')->assertOk()->assertSee('Stok habis')->assertSee('Rp12.345');
      }

      public function test_old_home_search_links_redirect_to_products_page(): void
      {
            $this->get('/?search=telur&category=sembako')->assertRedirect(route('products.index', ['q' => 'telur', 'kategori' => 'sembako']));
            $this->get('/?search=telur')->assertRedirect(route('products.index', ['q' => 'telur']));
      }

      public function test_request_card_is_hidden_until_store_whatsapp_is_configured(): void
      {
            // Nomor bawaan bukan nomor warung: kartu tidak boleh mengarah ke nomor asing
            $this->get('/')->assertOk()->assertDontSee('Barang belum ketemu?');

            StoreSetting::current()->update(['whatsapp_number' => '081355551234', 'store_name' => 'Warung Kangkin']);

            $this->get('/')->assertOk()->assertSee('Barang belum ketemu?')->assertSee('https://wa.me/6281355551234?text=', false);
      }

      public function test_request_card_carries_the_searched_term_safely(): void
      {
            StoreSetting::current()->update(['whatsapp_number' => '081355551234']);
            $this->product('Beras Pulen');

            $term = 'sabun colek "><script>alert(1)</script>';
            $html = Livewire::test(Catalog::class)->set('search', $term)->assertSee('Barang tidak ditemukan')->html();

            $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
            $this->assertStringContainsString(rawurlencode('saya mencari "' . $term . '"'), $html);
            $this->assertStringContainsString('https://wa.me/6281355551234?text=', $html);
      }
}