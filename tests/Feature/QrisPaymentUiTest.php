<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PaymentAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrisPaymentUiTest extends TestCase
{
      use RefreshDatabase;

      private function order(array $attrs = []): Order
      {
            return Order::create(array_merge([
                  'order_code' => 'WK-261223-Q001',
                  'customer_name' => 'Siti Aminah',
                  'customer_phone' => '081298760001',
                  'pickup_time_slot' => 'Hari ini, 10:00 - 10:30',
                  'payment_method' => 'qris',
                  'payment_status' => 'unpaid',
                  'order_status' => 'pending',
                  'total_amount' => 14500,
            ], $attrs));
      }

      private function url(Order $order): string
      {
            return route('orders.show', ['order' => $order->order_code, 'token' => $order->access_token]);
      }

      public function test_unpaid_qris_order_offers_save_image_copy_amount_and_guidance(): void
      {
            PaymentAccount::create(['type' => 'qris', 'provider_name' => 'QRIS', 'account_number' => '-', 'account_holder' => 'Warung Kangkin', 'qr_image_path' => 'qris/toko.png', 'is_active' => true]);
            $order = $this->order();

            $this->get($this->url($order))->assertOk()
                  ->assertSee('Simpan Gambar QRIS')
                  ->assertSee('warungSaveImage', false)
                  ->assertSee('/storage/qris/toko.png', false)
                  ->assertSee('Salin nominal')
                  ->assertSee('Bayar dari satu HP?');
      }

      public function test_paid_or_cash_orders_do_not_show_qris_save_button(): void
      {
            PaymentAccount::create(['type' => 'qris', 'provider_name' => 'QRIS', 'account_number' => '-', 'account_holder' => 'Warung Kangkin', 'qr_image_path' => 'qris/toko.png', 'is_active' => true]);

            $paid = $this->order(['payment_status' => 'paid']);
            $this->get($this->url($paid))->assertOk()->assertDontSee('Simpan Gambar QRIS');

            $cod = $this->order(['order_code' => 'WK-261223-Q002', 'payment_method' => 'cod']);
            $this->get($this->url($cod))->assertOk()->assertDontSee('Simpan Gambar QRIS');
      }

      public function test_install_card_is_dismissible_and_only_on_running_orders(): void
      {
            $running = $this->order();
            $this->get($this->url($running))->assertOk()
                  ->assertSee('wk-install-dismissed-order', false)
                  ->assertSee('Tutup ajakan pasang');

            $done = $this->order(['order_code' => 'WK-261223-Q003', 'order_status' => 'completed', 'payment_status' => 'paid']);
            $this->get($this->url($done))->assertOk()->assertDontSee('wk-install-dismissed-order', false);
      }
}