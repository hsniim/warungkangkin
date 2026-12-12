<?php

namespace App\Livewire;

use App\Models\Product;
use App\Services\CartService;
use Livewire\Component;

class ProductDetail extends Component
{
    public Product $product;
    public ?int $selectedUnitId = null;
    public int $qty = 1;

    public function mount(Product $product): void
    {
        if (! $product->is_active) {
            abort(404);
        }

        $this->product = $product->load(['category', 'units', 'reviews']);

        $defaultUnit = $this->product->units->firstWhere('is_default', true)
            ?? $this->product->units->first();

        $this->selectedUnitId = $defaultUnit?->id;
    }

    public function selectUnit(int $unitId): void
    {
        $this->selectedUnitId = $unitId;
        $this->qty = 1;
    }

    public function incrementQty(): void
    {
        $unit = $this->product->units->firstWhere('id', $this->selectedUnitId);
        if (! $unit || $unit->conversion_qty <= 0) {
            return;
        }

        $maxQty = (int) floor($this->product->stock_qty / $unit->conversion_qty);
        if ($this->qty < $maxQty) {
            $this->qty++;
        }
    }

    public function decrementQty(): void
    {
        if ($this->qty > 1) {
            $this->qty--;
        }
    }

    public function addToCart(CartService $cartService): void
    {
        if (! $this->selectedUnitId) {
            return;
        }

        $result = $cartService->add($this->selectedUnitId, $this->qty);

        if (! $result['success']) {
            $this->dispatch('toast', message: $result['message'], type: 'error');
            return;
        }

        $this->qty = 1;
        $this->dispatch('cart-updated', totalItems: $cartService->getCart()['total_items']);
        $this->dispatch('toast', message: $result['message'], type: 'success');
        $this->dispatch('item-added-feedback');
    }

    public function buyNow(CartService $cartService): void
    {
        if (! $this->selectedUnitId) {
            return;
        }

        $result = $cartService->setExpressItem($this->selectedUnitId, $this->qty);

        if (! $result['success']) {
            $this->dispatch('toast', message: $result['message'], type: 'error');
            return;
        }

        $this->redirectRoute('checkout', ['mode' => 'express'], navigate: true);
    }

    public function render(CartService $cartService)
    {
        $selectedUnit = $this->product->units->firstWhere('id', $this->selectedUnitId);
        $maxAvailable = ($selectedUnit && $selectedUnit->conversion_qty > 0)
            ? (int) floor($this->product->stock_qty / $selectedUnit->conversion_qty)
            : 0;

        $cart = $cartService->getCart();
        $inCartQtyForSelected = 0;
        foreach ($cart['items'] as $item) {
            if ($item['unit_id'] === $this->selectedUnitId) {
                $inCartQtyForSelected = $item['qty'];
                break;
            }
        }

        return view('livewire.product-detail', [
            'selectedUnit' => $selectedUnit,
            'maxAvailable' => $maxAvailable,
            'inCartQtyForSelected' => $inCartQtyForSelected,
        ]);
    }
}