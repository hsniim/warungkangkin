<?php

namespace App\Livewire;

use App\Models\Order;
use App\Models\Review;
use App\Livewire\Concerns\WithPhoneVerification;
use App\Services\OrderService;
use App\Services\ReverseOtpService;
use App\Services\WhatsAppGatewayService;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

class OrderHistory extends Component
{
      use WithPhoneVerification;

      public string $phone = '';

      protected function verificationPurpose(): string
      {
            return 'orders';
      }

      protected function afterPhoneVerified(string $localPhone): void
      {
            $this->phone = $localPhone;
      }

      public function mount(): void
      {
            if (Auth::check() && Auth::user()->phone) {
                  $this->phone = Auth::user()->phone;
            } else {
                  $this->phone = session('last_customer_phone', '');
            }
      }

      public function searchOrders(OrderService $orderService): void
      {
            $rateKey = 'order-lookup:' . request()->ip();
            if (RateLimiter::tooManyAttempts($rateKey, 10)) {
                  $seconds = RateLimiter::availableIn($rateKey);
                  $this->dispatch('toast', message: "Terlalu banyak percobaan pencarian. Coba lagi dalam {$seconds} detik.", type: 'error');
                  return;
            }
            RateLimiter::hit($rateKey, 60);

            if (trim($this->phone) !== '') {
                  $this->phone = $orderService->normalizePhone($this->phone);
                  session(['last_customer_phone' => $this->phone]);
            }
      }

      public function render(OrderService $orderService, ReverseOtpService $otpService, WhatsAppGatewayService $waGateway)
      {
            $this->waGatewayAvailable = $waGateway->isAvailable();
            $needsVerification = false;
            $user = Auth::user();
            $normalizedPhone = trim($this->phone) !== '' ? $orderService->normalizePhone($this->phone) : '';

            $orders = collect();

            if ($user && ! $user->isAdmin() && ($normalizedPhone === '' || $normalizedPhone === ($user->phone ?? ''))) {
                  $orders = Order::with('items')
                        ->where(function ($q) use ($user) {
                              $q->where('user_id', $user->id);
                              // Pesanan lama berdasarkan nomor hanya ditautkan bila nomor akun sudah terbukti milik pemilik akun
                              if ($user->phone && $user->phone_verified_at !== null) {
                                    $q->orWhereIn('customer_phone', PhoneNormalizer::variants(PhoneNormalizer::toLocal($user->phone)));
                              }
                        })
                        ->latest()
                        ->limit(30)
                        ->get();
            } elseif ($normalizedPhone !== '' && preg_match('/^08[0-9]{8,12}$/', $normalizedPhone)) {
                  $query = Order::with('items')->where('customer_phone', $normalizedPhone);

                  // Tanpa bukti kepemilikan nomor, hanya pesanan yang dibuat/dibuka di perangkat ini yang tampil
                  if (! $otpService->isPhoneTrusted($normalizedPhone)) {
                        $query->whereIn('order_code', app(\App\Services\ActiveOrderService::class)->deviceCodes());
                        $needsVerification = true;
                  }

                  $orders = $query->latest()->limit(30)->get();
            }

            if ($orders->isNotEmpty()) {
                  $allowed = array_unique(array_merge(
                        (array) session('allowed_order_codes', []),
                        $orders->pluck('order_code')->toArray()
                  ));
                  session(['allowed_order_codes' => array_slice($allowed, -30)]);
            }

            $completedIds = $orders->where('order_status', 'completed')->pluck('id');
            $reviewedCountsByOrder = $completedIds->isNotEmpty()
                  ? Review::whereIn('order_id', $completedIds)
                  ->selectRaw('order_id, COUNT(DISTINCT product_id) as cnt')
                  ->groupBy('order_id')
                  ->pluck('cnt', 'order_id')
                  : collect();

            return view('livewire.order-history', [
                  'orders' => $orders,
                  'normalizedPhone' => $normalizedPhone,
                  'needsVerification' => $needsVerification,
                  'reviewedCountsByOrder' => $reviewedCountsByOrder,
            ]);
      }
}