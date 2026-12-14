<?php

namespace Tests\Feature;

use App\Livewire\Auth\Register;
use App\Livewire\Checkout;
use App\Livewire\OrderDetail;
use App\Livewire\Storefront;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Review;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\CartService;
use App\Services\PickupSlotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WarungSecurityAndOrderTest extends TestCase
{
      use RefreshDatabase;

      private function seedBasicProduct(int $stock = 50): array
      {
            StoreSetting::create([
                  'store_name' => 'Warung Kangkin',
                  'is_open' => true,
                  'open_time' => '05:00',
                  'close_time' => '21:00',
                  'prep_minutes' => 30,
                  'whatsapp_number' => '6281234567890',
            ]);

            $category = Category::create([
                  'name' => 'Sembako',
                  'slug' => 'sembako',
                  'icon' => '🌾',
                  'sort_order' => 1,
                  'is_active' => true,
            ]);

            $product = Product::create([
                  'category_id' => $category->id,
                  'name' => 'Beras Ramos',
                  'slug' => 'beras-ramos',
                  'base_unit' => 'kg',
                  'stock_qty' => $stock,
                  'min_stock_alert' => 5,
                  'is_active' => true,
            ]);

            $unit = ProductUnit::create([
                  'product_id' => $product->id,
                  'unit_name' => '1 Kg',
                  'conversion_qty' => 1,
                  'price' => 14500,
                  'is_default' => true,
            ]);

            return [$product, $unit];
      }

      public function test_checkout_validates_payload_and_deducts_stock_safely(): void
      {
            [$product, $unit] = $this->seedBasicProduct(20);

            app(CartService::class)->add($unit->id, 2);
            $validSlot = app(PickupSlotService::class)->getAvailableSlots()['default_slot'];

            // Tolak input tidak valid jika dipanggil langsung tanpa melewati modal
            Livewire::test(Checkout::class)
                  ->set('customer_name', '')
                  ->set('customer_phone', '123')
                  ->set('payment_method', 'gratis')
                  ->set('pickup_time_slot', 'kapan saja')
                  ->call('placeOrder')
                  ->assertHasErrors(['customer_name', 'customer_phone', 'pickup_time_slot', 'payment_method']);

            $this->assertDatabaseCount('orders', 0);

            // Proses pesanan sah
            Livewire::test(Checkout::class)
                  ->set('customer_name', 'Budi Santoso')
                  ->set('customer_phone', '081234567890')
                  ->set('pickup_time_slot', $validSlot)
                  ->set('payment_method', 'cod')
                  ->set('notes', 'Tolong karung yang rapi')
                  ->call('placeOrder')
                  ->assertHasNoErrors();

            $this->assertDatabaseHas('orders', [
                  'customer_name' => 'Budi Santoso',
                  'customer_phone' => '081234567890',
                  'payment_method' => 'cod',
                  'total_amount' => 29000,
            ]);

            $this->assertEquals(18, $product->fresh()->stock_qty);
            $this->assertEquals(2, $product->fresh()->sold_count);
      }

      public function test_order_detail_blocks_unauthorized_access_and_allows_valid_token(): void
      {
            [$product, $unit] = $this->seedBasicProduct(10);

            $order = Order::create([
                  'order_code' => 'WK-261214-TEST',
                  'customer_name' => 'Siti Aminah',
                  'customer_phone' => '081298765432',
                  'pickup_time_slot' => '10:00 - 10:30',
                  'payment_method' => 'cod',
                  'payment_status' => 'unpaid',
                  'order_status' => 'confirmed',
                  'total_amount' => 14500,
            ]);

            // Tanpa token dan tanpa sesi pemesan -> harus 403
            $this->get(route('orders.show', ['order' => $order->order_code]))
                  ->assertForbidden();

            // Dengan token resmi nota -> harus 200
            $this->get(route('orders.show', ['order' => $order->order_code, 'token' => $order->access_token]))
                  ->assertOk();
      }

      public function test_cancelling_order_restores_stock_and_sold_count(): void
      {
            [$product, $unit] = $this->seedBasicProduct(10);
            $product->update(['sold_count' => 3]);

            $order = Order::create([
                  'order_code' => 'WK-261214-CNCL',
                  'customer_name' => 'Andi',
                  'customer_phone' => '081211112222',
                  'pickup_time_slot' => '11:00 - 11:30',
                  'payment_method' => 'cod',
                  'payment_status' => 'unpaid',
                  'order_status' => 'confirmed',
                  'total_amount' => 43500,
            ]);

            $order->items()->create([
                  'product_id' => $product->id,
                  'product_name_snapshot' => $product->name,
                  'unit_name_snapshot' => $unit->unit_name,
                  'conversion_qty_snapshot' => 1,
                  'qty' => 3,
                  'unit_price' => 14500,
                  'subtotal' => 43500,
            ]);

            Livewire::withQueryParams(['token' => $order->access_token])
                  ->test(OrderDetail::class, ['order' => $order])
                  ->call('cancelByCustomer');

            $this->assertEquals('cancelled', $order->fresh()->order_status);
            $this->assertEquals(13, $product->fresh()->stock_qty);
            $this->assertEquals(0, $product->fresh()->sold_count);
      }

      public function test_registering_with_existing_phone_does_not_claim_unverified_orders(): void
      {
            $oldOrder = Order::create([
                  'order_code' => 'WK-261214-OLD1',
                  'customer_name' => 'Pemilik Asli',
                  'customer_phone' => '081255556666',
                  'pickup_time_slot' => '09:00 - 09:30',
                  'payment_method' => 'cod',
                  'payment_status' => 'paid',
                  'order_status' => 'completed',
                  'total_amount' => 25000,
            ]);

            Livewire::test(Register::class)
                  ->set('name', 'Pendaftar Baru')
                  ->set('phone', '081255556666')
                  ->set('password', 'rahasia123')
                  ->set('password_confirmation', 'rahasia123')
                  ->call('register')
                  ->assertHasNoErrors();

            $this->assertNull($oldOrder->fresh()->user_id);
      }

      public function test_storefront_rating_ignores_flagged_or_rejected_reviews(): void
      {
            [$product, $unit] = $this->seedBasicProduct(10);

            $order1 = Order::create([
                  'order_code' => 'WK-261214-RV01',
                  'customer_name' => 'Pembeli 1',
                  'customer_phone' => '081200000001',
                  'pickup_time_slot' => '08:00 - 08:30',
                  'payment_method' => 'cod',
                  'payment_status' => 'paid',
                  'order_status' => 'completed',
                  'total_amount' => 14500,
            ]);

            $order2 = Order::create([
                  'order_code' => 'WK-261214-RV02',
                  'customer_name' => 'Pembeli 2',
                  'customer_phone' => '081200000002',
                  'pickup_time_slot' => '08:30 - 09:00',
                  'payment_method' => 'cod',
                  'payment_status' => 'paid',
                  'order_status' => 'completed',
                  'total_amount' => 14500,
            ]);

            Review::create([
                  'order_id' => $order1->id,
                  'product_id' => $product->id,
                  'customer_name' => 'Pembeli 1',
                  'rating' => 5,
                  'moderation_status' => 'approved',
            ]);

            Review::create([
                  'order_id' => $order2->id,
                  'product_id' => $product->id,
                  'customer_name' => 'Pembeli 2',
                  'rating' => 1,
                  'moderation_status' => 'flagged',
            ]);

            $product->recalculateRating();

            $this->assertEquals(5.00, (float) $product->fresh()->rating_avg);
            $this->assertEquals(1, (int) $product->fresh()->reviews_count);

            Livewire::test(Storefront::class)->assertOk();
      }

      public function test_non_admin_user_cannot_access_admin_panel(): void
      {
            $customer = User::factory()->create([
                  'role' => 'customer',
                  'phone' => '081277778888',
            ]);

            $response = $this->actingAs($customer)
                  ->get(route('admin.orders'));

            $this->assertTrue(in_array($response->getStatusCode(), [302, 403], true));
      }
}