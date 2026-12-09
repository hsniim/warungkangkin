<?php

namespace App\Livewire;

use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use RuntimeException;

class Checkout extends Component
{
      public string $customer_name = '';
      public string $customer_phone = '';
      public string $pickup_time_slot = 'Secepatnya (15 - 30 menit lagi)';
      public string $payment_method = 'cod';
      public string $notes = '';

      public function mount(CartService $cartService): void
      {
            if (empty($cartService->getCart()['items'])) {
                  $this->redirectRoute('home', navigate: true);
                  return;
            }

            if (Auth::check()) {
                  $this->customer_name = Auth::user()->name;
                  $this->customer_phone = Auth::user()->phone ?? '';
            } else {
                  $this->customer_phone = session('last_customer_phone', '');
            }
      }

      public function placeOrder(OrderService $orderService): void
      {
            $validated = $this->validate([
                  'customer_name' => ['required', 'string', 'min:2', 'max:100'],
                  'customer_phone' => ['required', 'string', 'min:9', 'max:20'],
                  'pickup_time_slot' => ['required', 'string', 'max:60'],
                  'payment_method' => ['required', 'in:cod,transfer,qris'],
                  'notes' => ['nullable', 'string', 'max:300'],
            ], [
                  'customer_name.required' => 'Nama pemesan wajib diisi.',
                  'customer_phone.required' => 'Nomor WhatsApp wajib diisi untuk konfirmasi pengambilan.',
                  'customer_phone.min' => 'Nomor WhatsApp minimal 9 digit.',
            ]);

            try {
                  $order = $orderService->createPickupOrder($validated);

                  $this->dispatch('cart-updated', totalItems: 0);
                  $this->redirectRoute('orders.show', ['order' => $order->order_code], navigate: true);
            } catch (RuntimeException $e) {
                  $this->dispatch('toast', message: $e->getMessage(), type: 'error');
            }
      }

      public function render(CartService $cartService)
      {
            $pickupSlots = [
                  'Secepatnya (15 - 30 menit lagi)',
                  'Hari ini, 08:00 - 10:00',
                  'Hari ini, 10:00 - 12:00',
                  'Hari ini, 13:00 - 15:00',
                  'Hari ini, 16:00 - 18:00',
                  'Hari ini, 19:00 - 21:00',
            ];

            return view('livewire.checkout', [
                  'cart' => $cartService->getCart(),
                  'pickupSlots' => $pickupSlots,
            ]);
      }
}