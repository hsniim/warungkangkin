<?php

namespace Tests\Feature;

use App\Livewire\Storefront;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class RepeatPurchaseTest extends TestCase
{
      use RefreshDatabase;

      private Category $cat;

      protected function setUp(): void
      {
            parent::setUp();
            Cache::flush();
            $this->cat = Category::create(['name' => 'Sembako', 'slug' => 'sembako', 'icon' => '🌾', 'sort_order' => 1]);
      }

      private function product(string $name, int $stock = 100, array $units = [['1 Pcs', 1, 10000]]): Product
      {
            $p = Product::create([
                  'category_id' => $this->cat->id,
                  'name' => $name,
                  'slug' => Str::slug($name),
                  'base_unit' => 'pcs',
                  'stock_qty' => $stock,
                  'min_stock_alert' => 5,
                  'is_active' => true,
            ]);
            foreach ($units as $i => [$n, $q, $price]) {
                  $p->units()->create(['unit_name' => $n, 'conversion_qty' => $q, 'price' => $price, 'is_default' => $i === 0]);
            }

            return $p;
      }

      private function completedOrder(User $user, Product $product): Order
      {
            $order = Order::create([
                  'order_code' => 'WK-T' . Str::random(6),
                  'user_id' => $user->id,
                  'customer_name' => 'Budi',
                  'customer_phone' => '081234567890',
                  'pickup_time_slot' => '10:00',
                  'payment_method' => 'cod',
                  'payment_status' => 'paid',
                  'order_status' => 'completed',
                  'total_amount' => 10000,
            ]);
            $unit = $product->units->first();
            $order->items()->create([
                  'product_id' => $product->id,
                  'product_unit_id' => $unit->id,
                  'product_name_snapshot' => $product->name,
                  'unit_name_snapshot' => $unit->unit_name,
                  'conversion_qty_snapshot' => 1,
                  'qty' => 1,
                  'unit_price' => 10000,
                  'subtotal' => 10000,
            ]);

            return $order;
      }

      public function test_guest_without_history_sees_no_buy_again_section(): void
      {
            $this->product('Gula');
            $this->get('/')->assertOk()->assertDontSee('Beli Lagi');
      }

      public function test_logged_in_customer_sees_completed_products_and_can_add_all(): void
      {
            $user = User::factory()->create(['phone' => '08' . random_int(1000000000, 9999999999)]);
            $a = $this->product('Gula Pasir');
            $b = $this->product('Teh Celup');
            $this->completedOrder($user, $a);
            $this->completedOrder($user, $b);

            $this->actingAs($user)->get('/')->assertOk()->assertSee('Beli Lagi')->assertSee('Gula Pasir')->assertSee('Teh Celup');

            Livewire::actingAs($user)->test(Storefront::class)
                  ->call('addAllRecent')
                  ->assertDispatched('cart-updated')
                  ->assertDispatched('toast');
      }

      public function test_sold_out_products_are_hidden_and_other_users_history_is_not_shown(): void
      {
            $user = User::factory()->create(['phone' => '08' . random_int(1000000000, 9999999999)]);
            $other = User::factory()->create(['phone' => '08' . random_int(1000000000, 9999999999)]);
            $this->completedOrder($user, $this->product('Barang Habis', 0));
            $this->completedOrder($other, $this->product('Punya Orang Lain'));

            $this->actingAs($user)->get('/')->assertOk()->assertDontSee('Beli Lagi')->assertDontSee('Punya Orang Lain');
      }

      public function test_guest_cookie_history_is_used_and_forged_cookie_is_ignored(): void
      {
            $p = $this->product('Kopi Sachet');
            $unitId = $p->units->first()->id;

            $this->withCookie('wk_recent', json_encode([$unitId, 'x', -3, 99999]))->get('/')
                  ->assertOk()->assertSee('Beli Lagi')->assertSee('Kopi Sachet');
      }

      public function test_forged_plain_guest_cookie_is_ignored(): void
      {
            $p = $this->product('Kopi Sachet');

            $this->withUnencryptedCookie('wk_recent', json_encode([$p->units->first()->id]))->get('/')
                  ->assertOk()->assertDontSee('Beli Lagi');
      }

      public function test_savings_label_shows_only_when_bigger_unit_is_cheaper(): void
      {
            $this->product('Beras', 100, [['1 Kg', 1, 14000], ['5 Kg', 5, 67500]]);
            $this->product('Telur', 100, [['1 Butir', 1, 2000], ['10 Butir', 10, 20000]]);

            $this->get('/produk')->assertOk()->assertSee('Hemat 3% beli 5 Kg')->assertDontSee('beli 10 Butir');

            $this->get('/produk/beras')->assertOk()->assertSee('hemat Rp2.500 dibanding 5× 1 Kg');
            $this->get('/produk/telur')->assertOk()->assertDontSee('dibanding');
      }
}