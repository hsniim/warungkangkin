<?php

namespace App\Livewire;

use App\Models\PaymentAccount;
use App\Models\StoreSetting;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\PickupSlotService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;
use RuntimeException;

class Checkout extends Component
{
      #[Url(except: 'cart')]
      public string $mode = 'cart';

      public string $idempotencyKey = '';
      public array $cartWarnings = [];
      public bool $showConfirmModal = false;

      public string $customer_name = '';
      public string $customer_phone = '';
      public string $pickup_time_slot = '';
      public string $payment_method = 'cod';
      public string $notes = '';

      public function mount(CartService $cartService, PickupSlotService $slotService): void
      {
            $this->idempotencyKey = (string) Str::uuid();

            $activeCart = $this->mode === 'express'
                  ? $cartService->getExpressCart()
                  : $cartService->getCart();

            if (empty($activeCart['items'])) {
                  $this->redirectRoute('home', navigate: true);
                  return;
            }

            if (! empty($activeCart['warnings'])) {
                  $this->cartWarnings = $activeCart['warnings'];
                  if ($this->mode !== 'express') {
                        $cartService->acknowledgePriceChanges();
                  }
            }

            $slotInfo = $slotService->getAvailableSlots();
            $this->pickup_time_slot = $slotInfo['default_slot'];

            $availability = $this->getPaymentAvailability((float) $activeCart['total_amount']);
            if (! $availability['can_cod']) {
                  $this->payment_method = $availability['has_qris']
                        ? 'qris'
                        : ($availability['has_transfer'] ? 'transfer' : 'cod');
            }

            if (Auth::check()) {
                  $this->customer_name = Auth::user()->name;
                  $this->customer_phone = Auth::user()->phone ?? '';
            } else {
                  $this->customer_phone = session('last_customer_phone', '');
            }
      }

      public function reviewBeforeOrder(CartService $cartService, PickupSlotService $slotService): void
      {
            $slotInfo = $slotService->getAvailableSlots();

            if (! in_array($this->pickup_time_slot, $slotInfo['slots'], true)) {
                  $this->pickup_time_slot = $slotInfo['default_slot'];
                  $this->dispatch('toast', message: 'Jam ambil disesuaikan dengan waktu terkini, silakan periksa kembali.', type: 'error');
                  return;
            }

            $this->validate([
                  'customer_name' => ['required', 'string', 'min:2', 'max:100'],
                  'customer_phone' => ['required', 'string', 'min:10', 'max:16'],
                  'pickup_time_slot' => ['required', 'string', 'max:60'],
                  'payment_method' => ['required', 'in:cod,transfer,qris'],
                  'notes' => ['nullable', 'string', 'max:300'],
            ], [
                  'customer_name.required' => 'Nama pemesan wajib diisi.',
                  'customer_phone.required' => 'Nomor WhatsApp wajib diisi untuk konfirmasi pengambilan.',
                  'customer_phone.min' => 'Nomor WhatsApp minimal 10 digit (contoh: 081234567890).',
            ]);

            $cart = $this->mode === 'express' ? $cartService->getExpressCart() : $cartService->getCart();
            $availability = $this->getPaymentAvailability((float) ($cart['total_amount'] ?? 0));

            if ($this->payment_method === 'qris' && ! $availability['has_qris']) {
                  $this->dispatch('toast', message: 'Metode QRIS sedang tidak aktif. Silakan pilih metode lain.', type: 'error');
                  return;
            }

            if ($this->payment_method === 'transfer' && ! $availability['has_transfer']) {
                  $this->dispatch('toast', message: 'Metode Transfer Bank sedang tidak aktif. Silakan pilih metode lain.', type: 'error');
                  return;
            }

            $this->showConfirmModal = true;
      }

      public function placeOrder(OrderService $orderService, CartService $cartService): void
      {
            $this->showConfirmModal = false;

            try {
                  $order = $orderService->createPickupOrder([
                        'customer_name' => $this->customer_name,
                        'customer_phone' => $this->customer_phone,
                        'pickup_time_slot' => $this->pickup_time_slot,
                        'payment_method' => $this->payment_method,
                        'notes' => $this->notes,
                  ], $this->mode, $this->idempotencyKey);

                  $this->dispatch('cart-updated', totalItems: $cartService->getCart()['total_items']);
                  $this->redirectRoute('orders.show', ['order' => $order->order_code], navigate: true);
            } catch (RuntimeException $e) {
                  $this->dispatch('toast', message: $e->getMessage(), type: 'error');
            }
      }

      private function getPaymentAvailability(float $totalAmount): array
      {
            $setting = StoreSetting::current();
            $maxCod = (float) $setting->max_cod_amount;

            $hasQris = PaymentAccount::where('type', 'qris')
                  ->where('is_active', true)
                  ->whereNotNull('qr_image_path')
                  ->exists();

            $hasTransfer = PaymentAccount::where('type', 'transfer')
                  ->where('is_active', true)
                  ->exists();

            $canCod = ($maxCod <= 0 || $totalAmount <= $maxCod);

            return [
                  'can_cod' => $canCod,
                  'max_cod' => $maxCod,
                  'has_qris' => $hasQris,
                  'has_transfer' => $hasTransfer,
            ];
      }

      public function render(CartService $cartService, PickupSlotService $slotService)
      {
            $cart = $this->mode === 'express'
                  ? $cartService->getExpressCart()
                  : $cartService->getCart();

            if (! empty($cart['warnings'])) {
                  $this->cartWarnings = array_unique(array_merge($this->cartWarnings, $cart['warnings']));
            }

            $availability = $this->getPaymentAvailability((float) $cart['total_amount']);

            if (! $availability['can_cod'] && $this->payment_method === 'cod') {
                  $this->payment_method = $availability['has_qris']
                        ? 'qris'
                        : ($availability['has_transfer'] ? 'transfer' : 'cod');
            }

            return view('livewire.checkout', [
                  'cart' => $cart,
                  'slotInfo' => $slotService->getAvailableSlots(),
                  'storeSetting' => StoreSetting::current(),
                  'availability' => $availability,
            ]);
      }
}