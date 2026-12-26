<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Services\ActiveOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ActiveOrdersTest extends TestCase
{
      use RefreshDatabase;

      private int $seq = 0;

      private function order(string $status, array $attrs = []): Order
      {
            $this->seq++;

            return Order::create(array_merge([
                  'order_code' => 'WK-261223-T' . str_pad((string) $this->seq, 3, '0', STR_PAD_LEFT),
                  'customer_name' => 'Siti Aminah',
                  'customer_phone' => '08129876' . str_pad((string) $this->seq, 4, '0', STR_PAD_LEFT),
                  'pickup_time_slot' => 'Hari ini, 10:00 - 10:30',
                  'payment_method' => 'cod',
                  'payment_status' => 'unpaid',
                  'order_status' => $status,
                  'total_amount' => 14500,
            ], $attrs));
      }

      private function customer(): User
      {
            return User::create(['name' => 'Budi', 'phone' => '081355550101', 'password' => 'Rahasia-Panjang-123', 'role' => 'customer']);
      }

      public function test_bottom_nav_has_exactly_four_tabs_and_no_orders_tab(): void
      {
            $html = Blade::render('<x-shop.bottom-nav page="home" :cart-count="0" />');

            foreach (['Beranda', 'Produk', 'Keranjang', 'Akun'] as $label) {
                  $this->assertStringContainsString($label, $html);
            }
            $this->assertStringNotContainsString('Pesanan', $html);
            $this->assertStringContainsString('grid-cols-4', $html);
            $this->assertStringContainsString(route('products.index'), $html);
      }

      public function test_no_badge_when_visitor_has_no_active_orders(): void
      {
            $this->get('/')->assertOk()->assertDontSee('data-order-badge', false);
            $this->get('/produk')->assertOk()->assertDontSee('data-order-badge', false);
      }

      public function test_guest_badge_counts_only_active_orders_from_session(): void
      {
            $unpaid = $this->order('pending');
            $processing = $this->order('packing');
            $ready = $this->order('ready_for_pickup');
            $done = $this->order('completed');
            $cancelled = $this->order('cancelled');

            $codes = [$unpaid->order_code, $processing->order_code, $ready->order_code, $done->order_code, $cancelled->order_code];

            $this->withSession(['allowed_order_codes' => $codes])->get('/')
                  ->assertOk()
                  ->assertSee('data-order-badge', false)
                  ->assertSee('3 pesanan aktif', false);
      }

      public function test_guest_badge_survives_session_loss_through_encrypted_device_cookie(): void
      {
            $ready = $this->order('ready_for_pickup');

            $this->withCookie(ActiveOrderService::COOKIE, json_encode([$ready->order_code]))->get('/akun')
                  ->assertOk()
                  ->assertSee('1 pesanan aktif', false)
                  ->assertSee($ready->order_code)
                  ->assertSee('Siap diambil')
                  ->assertSee('Tunjukkan kode ini di warung');
      }

      public function test_forged_plain_cookie_is_ignored(): void
      {
            $someoneElses = $this->order('ready_for_pickup');

            $this->withUnencryptedCookie(ActiveOrderService::COOKIE, json_encode([$someoneElses->order_code]))->get('/')
                  ->assertOk()
                  ->assertDontSee('data-order-badge', false);
      }

      public function test_cookie_is_cleaned_when_orders_are_finished(): void
      {
            $done = $this->order('completed');

            $this->withCookie(ActiveOrderService::COOKIE, json_encode([$done->order_code]))->get('/')
                  ->assertOk()
                  ->assertCookieExpired(ActiveOrderService::COOKIE);
      }

      public function test_opening_order_with_valid_token_remembers_it_on_the_device(): void
      {
            $order = $this->order('confirmed');

            $this->get(route('orders.show', ['order' => $order->order_code, 'token' => $order->access_token]))
                  ->assertOk()
                  ->assertCookie(ActiveOrderService::COOKIE, json_encode([$order->order_code]));
      }

      public function test_opening_order_without_token_is_forbidden_and_not_remembered(): void
      {
            $order = $this->order('confirmed');

            $this->get(route('orders.show', ['order' => $order->order_code]))
                  ->assertForbidden()
                  ->assertCookieMissing(ActiveOrderService::COOKIE);
      }

      public function test_logged_in_customer_sees_only_their_own_active_orders(): void
      {
            $me = $this->customer();
            $mine = $this->order('packing', ['user_id' => $me->id]);
            $this->order('packing'); // milik orang lain
            $this->order('completed', ['user_id' => $me->id]);

            $this->actingAs($me)->get('/akun')
                  ->assertOk()
                  ->assertSee($mine->order_code)
                  ->assertSee('1 pesanan aktif', false);
      }

      public function test_orders_with_same_phone_are_not_linked_before_phone_is_verified(): void
      {
            $me = $this->customer();
            $sameNumber = $this->order('pending', ['customer_phone' => $me->phone]);

            $this->actingAs($me)->get('/')->assertDontSee('data-order-badge', false);

            $me->forceFill(['phone_verified_at' => now()])->save();
            $this->actingAs($me->fresh())->get('/')->assertSee('1 pesanan aktif', false);
      }

      public function test_summary_splits_unpaid_processing_and_ready(): void
      {
            $codes = [
                  $this->order('pending')->order_code,
                  $this->order('confirmed')->order_code,
                  $this->order('packing')->order_code,
                  $this->order('ready_for_pickup')->order_code,
            ];

            $this->withSession(['allowed_order_codes' => $codes]);
            $summary = app(ActiveOrderService::class)->summary();

            $this->assertSame(['total' => 4, 'unpaid' => 1, 'processing' => 2, 'ready' => 1], $summary);
      }

      public function test_admin_gets_no_customer_badge_and_an_admin_tab(): void
      {
            $admin = User::create(['name' => 'Admin', 'phone' => '081355550102', 'password' => 'Rahasia-Panjang-123', 'role' => 'admin']);
            $order = $this->order('pending', ['user_id' => $admin->id]);

            $this->actingAs($admin)->withSession(['allowed_order_codes' => [$order->order_code]])->get('/')
                  ->assertOk()
                  ->assertDontSee('data-order-badge', false);
      }

      public function test_guest_account_page_and_history_page_link_together(): void
      {
            $this->get('/akun')->assertOk()->assertSee('Masuk')->assertSee('Daftar')->assertSee('Cek pesanan dengan nomor WhatsApp');
            $this->get('/pesanan')->assertOk()->assertSee('Riwayat pesanan')->assertSee(route('customer.account'));
      }

      public function test_guest_is_invited_to_register_after_ordering_but_members_and_cancelled_orders_are_not(): void
      {
            $order = $this->order('confirmed');
            $url = route('orders.show', ['order' => $order->order_code, 'token' => $order->access_token]);

            $this->get($url)->assertOk()->assertSee('Simpan riwayat pesanan')->assertSee(route('customer.register'));

            $this->actingAs($this->customer())->get($url)->assertOk()->assertDontSee('Simpan riwayat pesanan');

            $cancelled = $this->order('cancelled');
            $this->get(route('orders.show', ['order' => $cancelled->order_code, 'token' => $cancelled->access_token]))
                  ->assertOk()->assertDontSee('Simpan riwayat pesanan');
      }

      public function test_badge_endpoint_returns_fresh_count_without_caching(): void
      {
            $a = $this->order('packing');
            $b = $this->order('completed');

            $res = $this->withSession(['allowed_order_codes' => [$a->order_code, $b->order_code]])->getJson('/akun/badge');
            $res->assertOk()->assertExactJson(['total' => 1, 'notifications' => 0]);
            $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
      }

      public function test_badge_endpoint_is_zero_for_unknown_device(): void
      {
            $this->getJson('/akun/badge')->assertOk()->assertExactJson(['total' => 0, 'notifications' => 0]);
      }

      public function test_badge_polling_is_attached_only_when_there_is_a_badge(): void
      {
            $a = $this->order('packing');

            $this->withSession(['allowed_order_codes' => [$a->order_code]])->get('/')->assertOk()->assertSee('/akun/badge', false);
      }

      public function test_badge_polling_is_absent_without_orders(): void
      {
            $this->get('/')->assertOk()->assertDontSee('/akun/badge', false);
      }
}