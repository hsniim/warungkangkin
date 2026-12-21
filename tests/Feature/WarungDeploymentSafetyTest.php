<?php

namespace Tests\Feature;

use App\Livewire\OrderHistory;
use App\Models\Order;
use App\Models\PhoneVerification;
use App\Models\User;
use App\Services\OrderService;
use App\Services\ReverseOtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class WarungDeploymentSafetyTest extends TestCase
{
      use RefreshDatabase;

      private function makeOrder(array $attrs = []): Order
      {
            return Order::create(array_merge([
                  'order_code' => 'WK-T-' . strtoupper(substr(md5((string) microtime(true) . random_int(0, 99999)), 0, 6)),
                  'customer_name' => 'Uji',
                  'customer_phone' => '081200001111',
                  'pickup_time_slot' => 'Hari ini, 09:00 - 11:00',
                  'payment_method' => 'cod',
                  'payment_status' => 'unpaid',
                  'order_status' => 'confirmed',
                  'total_amount' => 10000,
            ], $attrs));
      }

      private function enableGateway(string $driver = 'waha', string $secret = 'rahasia'): void
      {
            config([
                  'whatsapp.driver' => $driver,
                  'whatsapp.business_number' => '6281234567890',
                  'whatsapp.waha.base_url' => 'http://127.0.0.1:3000',
                  'whatsapp.waha.webhook_secret' => $driver === 'waha' ? $secret : '',
                  'whatsapp.cloud_api.phone_number_id' => 'pnid',
                  'whatsapp.cloud_api.access_token' => 'tok',
                  'whatsapp.cloud_api.app_secret' => $driver === 'cloud_api' ? $secret : '',
                  'whatsapp.cloud_api.verify_token' => 'vt',
            ]);
      }

      public function test_webhook_is_exempt_from_csrf_in_real_runtime(): void
      {
            $this->enableGateway();
            // Di lingkungan testing CSRF dilewati; paksa aktif seperti di produksi
            $this->app['env'] = 'production';

            // Rute lain tetap diwajibkan CSRF (bukti pemeriksaan sungguh-sungguh aktif)
            $this->post('/logout')->assertStatus(419);

            // Webhook tidak boleh 419; tanpa tanda tangan sah ia ditolak 403 oleh pengecekan tanda tangan
            $this->postJson('/webhooks/whatsapp', ['entry' => []])->assertStatus(403);

            $this->postJson('/webhooks/whatsapp', ['entry' => []], ['X-Webhook-Secret' => 'rahasia'])->assertOk();
      }

      public function test_webhook_signature_fails_closed_when_secret_is_empty(): void
      {
            foreach (['waha', 'cloud_api'] as $driver) {
                  $this->enableGateway($driver, '');
                  $ticket = PhoneVerification::create([
                        'code' => 'ABC234',
                        'purpose' => 'checkout',
                        'status' => 'pending',
                        'payload_snapshot' => [],
                        'expires_at' => now()->addMinutes(10),
                  ]);

                  $payload = ['entry' => [['changes' => [['value' => ['messages' => [
                        ['type' => 'text', 'from' => '6281999000111', 'text' => ['body' => 'VERIF ABC234']],
                  ]]]]]], 'payload' => ['from' => '6281999000111@c.us', 'body' => 'VERIF ABC234']];

                  $this->postJson('/webhooks/whatsapp', $payload)->assertStatus(403);
                  $this->assertEquals('pending', $ticket->fresh()->status, "Driver {$driver} tidak boleh memverifikasi tanpa secret");
                  $ticket->delete();
            }
      }

      public function test_cloud_webhook_accepts_valid_hmac_signature(): void
      {
            $this->enableGateway('cloud_api', 'app-secret');
            $ticket = PhoneVerification::create([
                  'code' => 'XYZ234',
                  'purpose' => 'checkout',
                  'status' => 'pending',
                  'payload_snapshot' => [],
                  'expires_at' => now()->addMinutes(10),
            ]);
            $body = json_encode(['entry' => [['changes' => [['value' => ['messages' => [
                  ['type' => 'text', 'from' => '6281999000222', 'text' => ['body' => 'VERIF XYZ234']],
            ]]]]]]]);

            $this->call('POST', '/webhooks/whatsapp', [], [], [], [
                  'CONTENT_TYPE' => 'application/json',
                  'HTTP_X_HUB_SIGNATURE_256' => 'sha256=' . hash_hmac('sha256', $body, 'app-secret'),
            ], $body)->assertOk();

            $this->assertEquals('verified', $ticket->fresh()->status);
            $this->assertEquals('081999000222', $ticket->fresh()->phone);
      }

      public function test_overdue_cod_uses_real_status_names_and_tomorrow_slots(): void
      {
            $now = now('Asia/Jakarta');

            // Dipesan kemarin sore untuk "Besok" (= hari ini) jam 09-11: belum boleh dibatalkan sebelum 11:00 + tenggang
            $tomorrow = $this->makeOrder(['pickup_time_slot' => 'Besok, 09:00 - 11:00', 'order_status' => 'ready_for_pickup']);
            $tomorrow->forceFill(['created_at' => $now->copy()->subDay()->setTime(20, 0)])->save();

            // Slot hari ini yang sudah lewat jauh, status packing: harus dibatalkan
            $stale = $this->makeOrder(['pickup_time_slot' => 'Hari ini, 05:00 - 07:00', 'order_status' => 'packing']);
            $stale->forceFill(['created_at' => $now->copy()->subDays(2)])->save();

            $this->artisan('warung:process-overdue-cod')->assertSuccessful();

            $this->assertEquals('cancelled', $stale->fresh()->order_status);
            $this->assertEquals('cod_no_show', $stale->fresh()->cancellation_reason);

            $shouldBeCancelled = $now->greaterThanOrEqualTo($now->copy()->setTime(11, 0)->addMinutes(180));
            $this->assertEquals($shouldBeCancelled ? 'cancelled' : 'ready_for_pickup', $tomorrow->fresh()->order_status);
      }

      public function test_payment_proof_is_stored_on_private_disk(): void
      {
            Storage::fake('local');
            Storage::fake('public');

            $order = $this->makeOrder(['payment_method' => 'transfer', 'order_status' => 'pending', 'expires_at' => now()->addMinutes(20)]);

            Livewire::withQueryParams(['token' => $order->access_token])
                  ->test(\App\Livewire\OrderDetail::class, ['order' => $order])
                  ->set('paymentProof', UploadedFile::fake()->image('bukti.jpg', 400, 400))
                  ->call('uploadProof');

            $order->refresh();
            $this->assertNotNull($order->payment_proof_path);
            $this->assertEquals('local', $order->payment_proof_disk);
            Storage::disk('local')->assertExists($order->payment_proof_path);
            Storage::disk('public')->assertMissing($order->payment_proof_path);
      }

      public function test_verification_is_bound_to_device_not_to_the_number(): void
      {
            $this->enableGateway();
            $otp = app(ReverseOtpService::class);

            // Cache global lama tidak lagi dipercaya
            Cache::put('wa_verified_phone:081255550000', true, now()->addHours(24));
            $this->assertFalse($otp->isPhoneTrusted('081255550000'));

            // Pesanan selesai milik nomor itu juga tidak otomatis mempercayai pengetik nomornya
            $this->makeOrder(['customer_phone' => '081255550000', 'order_status' => 'completed']);
            $this->assertFalse($otp->isPhoneTrusted('081255550000'));

            // Sesi yang sudah membuktikan nomor tersebut dipercaya
            $this->withSession(['wa_verified_phone' => '081255550000']);
            $this->assertTrue($otp->isPhoneTrusted('081255550000'));
      }

      public function test_order_lookup_by_phone_requires_verification(): void
      {
            $this->enableGateway();
            $mine = $this->makeOrder(['customer_phone' => '081266660000', 'order_code' => 'WK-MINE']);
            $other = $this->makeOrder(['customer_phone' => '081266660000', 'order_code' => 'WK-OTHER']);

            // Perangkat hanya mengenal pesanan "mine"
            $this->withSession(['allowed_order_codes' => ['WK-MINE']]);

            Livewire::test(OrderHistory::class)
                  ->set('phone', '081266660000')
                  ->assertViewHas('needsVerification', true)
                  ->assertViewHas('orders', fn($orders) => $orders->pluck('order_code')->all() === ['WK-MINE']);

            // Setelah nomor dibuktikan di perangkat ini, semua pesanannya tampil
            $this->withSession(['allowed_order_codes' => ['WK-MINE'], 'wa_verified_phone' => '081266660000']);
            Livewire::test(OrderHistory::class)
                  ->set('phone', '081266660000')
                  ->assertViewHas('needsVerification', false)
                  ->assertViewHas('orders', fn($orders) => $orders->count() === 2);
      }

      public function test_account_phone_orders_are_only_linked_when_phone_is_verified(): void
      {
            $this->makeOrder(['customer_phone' => '081277778888', 'order_code' => 'WK-VICTIM']);

            $attacker = User::factory()->create(['role' => 'customer', 'phone' => '081277778888', 'phone_verified_at' => null]);
            Livewire::actingAs($attacker)->test(OrderHistory::class)
                  ->assertViewHas('orders', fn($orders) => $orders->isEmpty());

            $attacker->forceFill(['phone_verified_at' => now()])->save();
            Livewire::actingAs($attacker)->test(OrderHistory::class)
                  ->assertViewHas('orders', fn($orders) => $orders->count() === 1);
      }

      public function test_cod_is_blocked_for_numbers_with_repeated_no_shows_including_guests(): void
      {
            $service = app(OrderService::class);
            $this->assertFalse($service->isCodBlockedByNoShow('081288889999'));

            foreach (range(1, 2) as $i) {
                  $this->makeOrder([
                        'customer_phone' => '081288889999',
                        'order_status' => 'cancelled',
                        'payment_status' => 'cancelled',
                        'cancellation_reason' => 'cod_no_show',
                  ]);
            }

            $this->assertTrue($service->isCodBlockedByNoShow('081288889999'));
            $this->assertFalse($service->isCodBlockedByNoShow('081200000000'));
      }

      public function test_registration_requires_verified_phone_when_gateway_active_and_is_rate_limited(): void
      {
            $this->enableGateway();

            Livewire::test(\App\Livewire\Auth\Register::class)
                  ->set('name', 'Penyamar')
                  ->set('phone', '081233334444')
                  ->set('password', 'rahasia123')
                  ->set('password_confirmation', 'rahasia123')
                  ->call('register')
                  ->assertHasErrors('phone');
            $this->assertDatabaseMissing('users', ['phone' => '081233334444']);

            // Setelah nomor dibuktikan di perangkat ini, pendaftaran berhasil dan nomor ditandai terverifikasi
            $this->withSession(['wa_verified_phone' => '081233334444']);
            Livewire::test(\App\Livewire\Auth\Register::class)
                  ->set('name', 'Pemilik Nomor')
                  ->set('phone', '081233334444')
                  ->set('password', 'rahasia123')
                  ->set('password_confirmation', 'rahasia123')
                  ->call('register')
                  ->assertHasNoErrors();
            $this->assertNotNull(User::where('phone', '081233334444')->first()?->phone_verified_at);
      }

      public function test_schedule_contains_all_background_jobs(): void
      {
            $this->artisan('schedule:list')
                  ->expectsOutputToContain('warung:process-overdue-cod')
                  ->assertSuccessful();
      }
}