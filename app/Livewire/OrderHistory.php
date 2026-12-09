<?php

namespace App\Livewire;

use App\Models\Order;
use App\Services\OrderService;
use Livewire\Component;

class OrderHistory extends Component
{
      public string $query = '';

      public function mount(): void
      {
            $this->query = session('last_customer_phone', '');
      }

      public function render(OrderService $orderService)
      {
            $orders = collect();
            $cleanInput = trim($this->query);

            if ($cleanInput !== '') {
                  $normalizedPhone = $orderService->normalizePhone($cleanInput);

                  $orders = Order::withCount('items')
                        ->where('order_code', strtoupper($cleanInput))
                        ->orWhere('customer_phone', $normalizedPhone)
                        ->latest()
                        ->limit(15)
                        ->get();
            }

            return view('livewire.order-history', [
                  'orders' => $orders,
            ]);
      }
}