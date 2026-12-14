<?php

namespace App\Livewire;

use App\Models\Order;
use App\Models\Review;
use App\Services\OrderService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

class OrderHistory extends Component
{
      public string $phone = '';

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

      public function render(OrderService $orderService)
      {
            $user = Auth::user();
            $normalizedPhone = trim($this->phone) !== '' ? $orderService->normalizePhone($this->phone) : '';

            $orders = collect();

            if ($user && ! $user->isAdmin() && ($normalizedPhone === '' || $normalizedPhone === ($user->phone ?? ''))) {
                  $orders = Order::with('items')
                        ->where(function ($q) use ($user) {
                              $q->where('user_id', $user->id);
                              if ($user->phone) {
                                    $q->orWhere('customer_phone', $user->phone);
                              }
                        })
                        ->latest()
                        ->limit(30)
                        ->get();
            } elseif ($normalizedPhone !== '' && preg_match('/^08[0-9]{8,12}$/', $normalizedPhone)) {
                  $orders = Order::with('items')
                        ->where('customer_phone', $normalizedPhone)
                        ->latest()
                        ->limit(30)
                        ->get();
            }

            if ($orders->isNotEmpty()) {
                  $allowed = array_unique(array_merge(
                        session('allowed_order_codes', []),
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
                  'reviewedCountsByOrder' => $reviewedCountsByOrder,
            ]);
      }
}