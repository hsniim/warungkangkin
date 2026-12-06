<?php

namespace App\Livewire;

use App\Services\CartService;
use Livewire\Attributes\On;
use Livewire\Component;

class CartDrawer extends Component
{
      public bool $isOpen = false;

      #[On('open-cart')]
      public function open(): void
      {
            $this->isOpen = true;
      }

      #[On('cart-updated')]
      public function refreshCart(): void
      {
            // Memicu komponen me-render ulang daftar item saat Storefront menambah barang
      }

      public function increment(int $unitId, CartService $cartService): void
      {
            $result = $cartService->add($unitId, 1);
            $this->syncState($cartService, $result);
      }

      public function decrement(int $unitId, int $currentQty, CartService $cartService): void
      {
            $result = $cartService->updateQty($unitId, $currentQty - 1);
            $this->syncState($cartService, $result);
      }

      public function removeItem(int $unitId, CartService $cartService): void
      {
            $cartService->remove($unitId);
            $this->syncState($cartService, ['success' => true, 'message' => 'Item dihapus.']);
      }

      private function syncState(CartService $cartService, array $result): void
      {
            $cart = $cartService->getCart();
            $this->dispatch('cart-updated', totalItems: $cart['total_items']);

            if (! $result['success']) {
                  $this->dispatch(
                        'toast',
                        message: $result['message'],
                        type: 'error'
                  );
            }
      }

      public function render(CartService $cartService)
      {
            return view('livewire.cart-drawer', [
                  'cart' => $cartService->getCart(),
            ]);
      }
}