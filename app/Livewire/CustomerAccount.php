<?php

namespace App\Livewire;

use App\Models\Order;
use App\Services\ActiveOrderService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class CustomerAccount extends Component
{
      public function mount(): void
      {
            $user = Auth::user();

            // Tamu boleh membuka halaman ini (menampilkan pesanan aktif di perangkat dan ajakan masuk/daftar)
            if (! $user) {
                  return;
            }

            if ($user->isAdmin()) {
                  $this->redirectRoute('admin.settings', navigate: true);
                  return;
            }
      }

      public function render(ActiveOrderService $activeOrders)
      {
            $user = Auth::user();
            $completedOrdersCount = 0;

            if ($user) {
                  $completedOrdersCount = Order::where(function ($q) use ($user) {
                        $q->where('user_id', $user->id);
                        if ($user->phone) {
                              $q->orWhere('customer_phone', $user->phone);
                        }
                  })
                        ->where('order_status', 'completed')
                        ->count();
            }

            return view('livewire.customer-account', [
                  'user' => $user,
                  'completedOrdersCount' => $completedOrdersCount,
                  'activeOrders' => $activeOrders->activeOrders(),
                  'orderSummary' => $activeOrders->summary(),
            ]);
      }
}