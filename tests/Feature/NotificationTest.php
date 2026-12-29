<?php

namespace Tests\Feature;

use App\Livewire\Notifications;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderNotification;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NotificationTest extends TestCase
{
      use RefreshDatabase;

      private int $seq = 0;

      private function order(string $status = 'pending', array $attrs = []): Order
      {
            $this->seq++;

            return Order::create(array_merge([
                  'order_code' => 'WK-261225-N' . str_pad((string) $this->seq, 3, '0', STR_PAD_LEFT),
                  'customer_name' => 'Siti',
                  'customer_phone' => '08121234' . str_pad((string) $this->seq, 4, '0', STR_PAD_LEFT),
                  'pickup_time_slot' => 'Hari ini, 10:00 - 10:30',
                  'payment_method' => 'qris',
                  'payment_status' => 'unpaid',
                  'order_status' => $status,
                  'total_amount' => 14500,
            ], $attrs));
      }

      private function customer(string $phone = '081355550201'): User
      {
            return User::create(['name' => 'Budi', 'phone' => $phone, 'password' => 'Rahasia-Panjang-123', 'role' => 'customer']);
      }

      public function test_each_status_change_creates_one_notification_and_never_duplicates(): void
      {
            $order = $this->order('pending');
            $this->assertSame(0, OrderNotification::count());

            foreach (['confirmed', 'packing', 'ready_for_pickup', 'completed'] as $status) {
                  $order->update(['order_status' => $status]);
            }
            $this->assertSame(4, OrderNotification::count());

            $order->update(['order_status' => 'packing']);
            $order->update(['order_status' => 'packing', 'notes' => 'ubah catatan']);
            $this->assertSame(4, OrderNotification::count(), 'perubahan tanpa kejadian baru tidak menambah pemberitahuan');
      }

      public function test_payment_verification_and_cancellation_are_announced(): void
      {
            $paid = $this->order('pending');
            $paid->update(['payment_status' => 'paid', 'order_status' => 'confirmed']);
            $this->assertSame('Pembayaran diterima', OrderNotification::where('order_id', $paid->id)->value('title'));

            $cancelled = $this->order('pending');
            $cancelled->update(['order_status' => 'cancelled', 'payment_status' => 'cancelled']);
            $this->assertDatabaseHas('order_notifications', ['order_id' => $cancelled->id, 'type' => 'order_cancelled']);
      }

      public function test_user_sees_only_own_unread_count_and_page_marks_read_and_opens_order(): void
      {
            $me = $this->customer();
            $mine = $this->order('pending', ['user_id' => $me->id]);
            $other = $this->order('pending');
            $mine->update(['order_status' => 'ready_for_pickup']);
            $other->update(['order_status' => 'ready_for_pickup']);

            $this->actingAs($me)->get('/notifikasi')->assertOk()
                  ->assertSee('Pesanan siap diambil')
                  ->assertSee($mine->order_code)
                  ->assertDontSee($other->order_code);

            $id = OrderNotification::where('order_id', $mine->id)->value('id');
            Livewire::actingAs($me)->test(Notifications::class)
                  ->call('open', $id)
                  ->assertRedirect(route('orders.show', ['order' => $mine->order_code, 'token' => $mine->access_token]));

            $this->assertNotNull(OrderNotification::find($id)->read_at);
            $this->assertNull(OrderNotification::where('order_id', $other->id)->value('read_at'));
      }

      public function test_user_cannot_open_or_clear_someone_elses_notification(): void
      {
            $me = $this->customer();
            $other = $this->order('pending');
            $other->update(['order_status' => 'packing']);
            $id = OrderNotification::where('order_id', $other->id)->value('id');

            Livewire::actingAs($me)->test(Notifications::class)->call('open', $id)->assertNoRedirect()->call('markAllRead');

            $this->assertNull(OrderNotification::find($id)->read_at);
      }

      public function test_mark_all_read_clears_badge_count(): void
      {
            $me = $this->customer();
            $order = $this->order('pending', ['user_id' => $me->id]);
            $order->update(['order_status' => 'confirmed']);
            $order->update(['order_status' => 'packing']);

            $this->actingAs($me)->getJson('/akun/badge')->assertJsonPath('notifications', 2);

            Livewire::actingAs($me)->test(Notifications::class)->call('markAllRead');

            $this->actingAs($me)->getJson('/akun/badge')->assertJsonPath('notifications', 0);
      }

      public function test_guest_gets_notifications_for_orders_on_this_device_only(): void
      {
            $mine = $this->order('pending');
            $other = $this->order('pending');
            $mine->update(['order_status' => 'packing']);
            $other->update(['order_status' => 'packing']);

            $this->withSession(['allowed_order_codes' => [$mine->order_code]])
                  ->getJson('/akun/badge')->assertJsonPath('notifications', 1);
      }

      public function test_other_device_gets_no_notifications_of_an_order_it_does_not_own(): void
      {
            $other = $this->order('pending');
            $other->update(['order_status' => 'packing']);

            $this->getJson('/akun/badge')->assertJsonPath('notifications', 0);
      }

      public function test_headset_and_bell_are_on_customer_pages_but_product_detail_keeps_only_cart(): void
      {
            $cat = Category::create(['name' => 'Makanan', 'slug' => 'makanan', 'icon' => '🍚']);
            $product = Product::create(['category_id' => $cat->id, 'name' => 'Gula Pasir', 'slug' => 'gula-pasir', 'base_unit' => 'kg', 'stock_qty' => 50, 'min_stock_alert' => 5, 'is_active' => true]);
            $product->units()->create(['unit_name' => '1 Kg', 'conversion_qty' => 1, 'price' => 16000, 'is_default' => true]);

            foreach (['/', '/produk', '/pesanan', '/akun'] as $url) {
                  $this->get($url)->assertOk()
                        ->assertSee('aria-label="Hubungi admin lewat WhatsApp"', false)
                        ->assertSee('aria-label="Notifikasi"', false);
            }

            // Header desktop (md ke atas) selalu lengkap; bar halaman ponsel di detail produk hanya memuat keranjang
            $html = $this->get('/produk/' . $product->slug)->assertOk()->getContent();
            $this->assertStringContainsString('data-desktop-header', $html);

            $mobile = preg_replace('#<header[^>]*data-desktop-header.*?</header>#s', '', $html);
            $this->assertStringContainsString('aria-label="Buka keranjang"', $mobile);
            $this->assertStringNotContainsString('aria-label="Notifikasi"', $mobile);
            $this->assertStringNotContainsString('aria-label="Hubungi admin lewat WhatsApp"', $mobile);
      }

      public function test_empty_state_and_old_notifications_are_pruned(): void
      {
            $this->get('/notifikasi')->assertOk()->assertSee('Belum ada notifikasi');

            $order = $this->order('pending');
            $order->update(['order_status' => 'packing']);
            OrderNotification::query()->update(['created_at' => now()->subDays(31)]);
            $order->update(['order_status' => 'completed']);

            $this->artisan('app:prune-old-data')->assertSuccessful();

            $this->assertSame(1, OrderNotification::count());
            $this->assertSame('order_completed', OrderNotification::first()->type);
      }

      public function test_bell_comes_before_headset_so_headset_is_rightmost(): void
      {
            $html = $this->get('/produk')->assertOk()->getContent();

            $this->assertLessThan(
                  strpos($html, 'aria-label="Hubungi admin lewat WhatsApp"'),
                  strpos($html, 'aria-label="Notifikasi"')
            );
      }

      public function test_back_link_points_to_previous_shop_page_and_ignores_foreign_referrers(): void
      {
            $this->withHeader('referer', url('/produk?urut=termurah'))->get('/notifikasi')
                  ->assertSeeHtml('href="' . url('/produk?urut=termurah') . '"');

            $this->withHeader('referer', 'https://example.com/jahat')->get('/notifikasi')
                  ->assertDontSee('example.com')->assertSeeHtml('href="' . route('home') . '"');
      }

      public function test_order_detail_back_uses_history_except_right_after_checkout(): void
      {
            $order = $this->order('pending');
            $url = route('orders.show', ['order' => $order->order_code, 'token' => $order->access_token]);

            $this->withHeader('referer', url('/pesanan'))->get($url)->assertOk()->assertSee('data-smart-back', false);
            $this->withHeader('referer', url('/checkout'))->get($url)->assertOk()->assertDontSee('data-smart-back', false);
      }
}