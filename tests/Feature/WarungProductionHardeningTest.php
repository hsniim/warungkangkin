<?php

namespace Tests\Feature;

use App\Http\Controllers\WhatsAppResumeController;
use App\Livewire\Checkout;
use App\Models\Category;
use App\Models\Order;
use App\Models\PhoneVerification;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\CartService;
use App\Services\PickupSlotService;
use App\Services\ReverseOtpService;
use App\Services\WhatsAppGatewayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class WarungProductionHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function seedProduct(int $stock = 20, int $price = 15000): array
    {
        StoreSetting::create([
            'store_name' => 'Warung Kangkin',
            'is_open' => true,
            'open_time' => '05:00',
            'close_time' => '22:00',
            'prep_minutes' => 30,
            'whatsapp_number' => '6281234567890',
            'max_cod_amount' => 500000,
        ]);

        $cat = Category::create([
            'name' => 'Sembako',
            'slug' => 'sembako',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $cat->id,
            'name' => 'Minyak Goreng 1L',
            'slug' => 'minyak-goreng-1l',
            'base_unit' => 'pcs',
            'stock_qty' => $stock,
            'min_stock_alert' => 3,
            'is_active' => true,
        ]);

        $unit = ProductUnit::create([
            'product_id' => $product->id,
            'unit_name' => '1 Liter',
            'conversion_qty' => 1,
            'price' => $price,
            'is_default' => true,
        ]);

        return [$product, $unit];
    }

    public function test_security_headers_are_attached_to_responses(): void
    {
        $this->seedProduct();

        $response = $this->get('/');
        $response->assertHeader('Referrer-Policy', 'same-origin');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Content-Security-Policy-Report-Only');
    }

    public function test_private_payment_proof_requires_order_token_or_admin(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('payment-proofs/bukti-rahasia.jpg', 'fake-image-content');

        $order = Order::create([
            'order_code' => 'WK-261218-PRF1',
            'customer_name' => 'Rina',
            'customer_phone' => '081233334444',
            'pickup_time_slot' => '10:00 - 10:30',
            'payment_method' => 'transfer',
            'payment_status' => 'waiting_verification',
            'payment_proof_path' => 'payment-proofs/bukti-rahasia.jpg',
            'payment_proof_disk' => 'local',
            'order_status' => 'pending',
            'total_amount' => 30000,
        ]);

        // Guest tanpa token ditolak (403)
        $this->get(route('orders.payment-proof', ['order' => $order->order_code]))
            ->assertForbidden();

        // Pemilik nota dengan token valid diizinkan (200)
        $this->get(route('orders.payment-proof', ['order' => $order->order_code, 'token' => $order->access_token]))
            ->assertOk();

        // Admin diizinkan (200)
        $admin = User::factory()->create(['role' => 'admin', 'phone' => '081299990000']);
        $this->actingAs($admin)
            ->get(route('orders.payment-proof', ['order' => $order->order_code]))
            ->assertOk();
    }

    public function test_overdue_cod_orders_warn_then_auto_cancel_and_restore_stock(): void
    {
        [$product, $unit] = $this->seedProduct(10);
        $product->update(['sold_count' => 2]);

        $order = Order::create([
            'order_code' => 'WK-261218-COD1',
            'customer_name' => 'Dedi',
            'customer_phone' => '081277771111',
            'pickup_time_slot' => '08:00 - 08:30',
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'order_status' => 'confirmed',
            'total_amount' => 30000,
        ]);
        $order->forceFill(['created_at' => now('Asia/Jakarta')->subHours(5)])->save();

        $order->items()->create([
            'product_id' => $product->id,
            'product_name_snapshot' => $product->name,
            'unit_name_snapshot' => $unit->unit_name,
            'conversion_qty_snapshot' => 1,
            'qty' => 2,
            'unit_price' => 15000,
            'subtotal' => 30000,
        ]);

        $this->artisan('warung:process-overdue-cod')->assertSuccessful();

        $this->assertEquals('cancelled', $order->fresh()->order_status);
        $this->assertEquals('cod_no_show', $order->fresh()->cancellation_reason);
        $this->assertEquals(12, $product->fresh()->stock_qty);
        $this->assertEquals(0, $product->fresh()->sold_count);
    }

    public function test_reverse_whatsapp_otp_flow_and_in_app_browser_resume(): void
    {
        Queue::fake();
        config([
            'whatsapp.driver' => 'cloud_api',
            'whatsapp.business_number' => '6281234567890',
            'whatsapp.cloud_api.phone_number_id' => '111222333',
            'whatsapp.cloud_api.access_token' => 'secret-token',
            'whatsapp.cloud_api.app_secret' => 'test-secret',
        ]);

        [$product, $unit] = $this->seedProduct(15, 20000);
        app(CartService::class)->add($unit->id, 2);

        $otpService = app(ReverseOtpService::class);
        $ticket = $otpService->createTicket('checkout', [
            'mode' => 'cart',
            'customer_name' => 'Pak Slamet',
            'customer_phone' => '081288889999',
            'pickup_time_slot' => app(PickupSlotService::class)->getAvailableSlots()['default_slot'],
            'payment_method' => 'cod',
            'notes' => 'Titip depan',
        ]);

        // Simulasikan webhook pesan masuk dari nomor HP Pak Slamet (format 628...)
        // Webhook wajib bertanda tangan HMAC (App Secret), sama seperti kiriman asli dari Meta
        $body = json_encode([
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'messages' => [[
                            'id' => 'wamid.123',
                            'from' => '6281288889999',
                            'type' => 'text',
                            'text' => ['body' => "VERIF {$ticket->code}"],
                        ]],
                    ],
                ]],
            ]],
        ]);
        $this->call('POST', route('webhooks.whatsapp.handle'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256=' . hash_hmac('sha256', $body, 'test-secret'),
        ], $body)->assertOk()->assertJson(['processed' => 1]);

        $this->assertEquals('verified', $ticket->fresh()->status);
        $this->assertEquals('081288889999', $ticket->fresh()->phone);

        // Buat Signed URL seperti yang dikirim ke WA pembeli
        $resumeUrl = URL::temporarySignedRoute('wa.verify.resume', now()->addMinutes(15), ['ticket' => $ticket->id]);

        // 1. Crawler pratinjau tautan WhatsApp TIDAK boleh menghanguskan tiket
        $this->withHeaders(['User-Agent' => 'WhatsApp/2.24.10 A'])
            ->get($resumeUrl)
            ->assertOk();
        $this->assertEquals('verified', $ticket->fresh()->status);

        // 2. Pembeli mengetuk tautan di In-App Browser baru -> tiket consumed & draf dipulihkan
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (Linux; Android 13) AppleWebKit/537.36'])
            ->get($resumeUrl)
            ->assertRedirect(route('checkout'));

        $this->assertEquals('consumed', $ticket->fresh()->status);
        $this->assertEquals('081288889999', session('wa_verified_phone'));
    }

    public function test_whatsapp_circuit_breaker_falls_back_gracefully_when_down(): void
    {
        config([
            'whatsapp.driver' => 'cloud_api',
            'whatsapp.business_number' => '6281234567890',
            'whatsapp.cloud_api.phone_number_id' => '111222333',
            'whatsapp.cloud_api.access_token' => 'secret-token',
            'whatsapp.unverified_max_cod_amount' => 100000,
        ]);

        [$product, $unit] = $this->seedProduct(15, 25000);
        app(CartService::class)->add($unit->id, 1);

        $gateway = app(WhatsAppGatewayService::class);
        $gateway->recordFailure('Timeout 1');
        $gateway->recordFailure('Timeout 2');
        $gateway->recordFailure('Timeout 3');

        $this->assertFalse($gateway->isAvailable());

        // Checkout tetap berjalan tanpa terblokir verifikasi WA
        Livewire::test(Checkout::class)
            ->assertSet('waGatewayAvailable', false)
            ->set('customer_name', 'Bu Ratna')
            ->set('customer_phone', '081311112222')
            ->set('payment_method', 'cod')
            ->call('placeOrder')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('orders', [
            'customer_name' => 'Bu Ratna',
            'customer_phone' => '081311112222',
        ]);
    }
}