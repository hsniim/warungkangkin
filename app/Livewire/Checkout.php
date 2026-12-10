<?php

namespace App\Livewire;

use App\Models\StoreSetting;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\PickupSlotService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use RuntimeException;

class Checkout extends Component
{
      #[Url(except: 'cart')]
      public string $mode = 'cart';

      public string $customer_name = '';
      public string $customer_phone = '';
      public string $pickup_time_slot = '';
      public string $payment_method = 'cod';
      public string $notes = '';

      public function mount(CartService $cartService, PickupSlotService $slotService): void
      {
            $activeCart = $this->mode === 'express'
                  ? $cartService->getExpressCart()
                  : $cartService->getCart();

            if (empty($activeCart['items'])) {
                  $this->redirectRoute('home', navigate: true);
                  return;
            }

            $slotInfo = $slotService->getAvailableSlots();
            $this->pickup_time_slot = $slotInfo['default_slot'];

            if (Auth::check()) {
                  $this->customer_name = Auth::user()->name;
                  $this->customer_phone = Auth::user()->phone ?? '';
            } else {
                  $this->customer_phone = session('last_customer_phone', '');
            }
      }

      public function placeOrder(OrderService $orderService, CartService $cartService, PickupSlotService $slotService): void
      {
            $slotInfo = $slotService->getAvailableSlots();

            // Pastikan slot yang dipilih masih valid terhadap jam live saat tombol ditekan
            if (! in_array($this->pickup_time_slot, $slotInfo['slots'], true)) {
                  $this->pickup_time_slot = $slotInfo['default_slot'];
                  $this->dispatch('toast', message: 'Jam ambil disesuaikan dengan waktu terkini, silakan periksa kembali.', type: 'error');
                  return;
            }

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
                  $order = $orderService->createPickupOrder($validated, $this->mode);

                  // Sinkronkan badge keranjang utama
                  $this->dispatch('cart-updated', totalItems: $cartService->getCart()['total_items']);
                  $this->redirectRoute('orders.show', ['order' => $order->order_code], navigate: true);
            } catch (RuntimeException $e) {
                  $this->dispatch('toast', message: $e->getMessage(), type: 'error');
            }
      }

      public function render(CartService $cartService, PickupSlotService $slotService)
      {
            $cart = $this->mode === 'express'
                  ? $cartService->getExpressCart()
                  : $cartService->getCart();

            return view('livewire.checkout', [
                  'cart' => $cart,
                  'slotInfo' => $slotService->getAvailableSlots(),
                  'storeSetting' => StoreSetting::current(),
            ]);
      }
}