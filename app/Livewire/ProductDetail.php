<?php

namespace App\Livewire;

use App\Models\Product;
use App\Services\CartService;
use Livewire\Component;

class ProductDetail extends Component
{
    public Product $product;
    public int $selectedUnitId = 0;
    public int $qty = 1;

    public function mount(Product $product): void
    {
        abort_unless($product->is_active, 404);

        $this->product = $product->load(['category', 'units', 'reviews'])
            ->loadAvg('reviews', 'rating')
            ->loadCount('reviews');

        $defaultUnit = $this->product->units->firstWhere('is_default', true)
            ?? $this->product->units->first();

        $this->selectedUnitId = $defaultUnit?->id ?? 0;
    }

    public function selectUnit(int $unitId): void
    {
        if ($this->product->units->contains('id', $unitId)) {
            $this->selectedUnitId = $unitId;
            $this->qty = 1;
        }
    }

    public function incrementQty(): void
    {
        $max = $this->getMaxUnitStock();
        if ($this->qty < $max) {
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
        $result = $cartService->add($this->selectedUnitId, $this->qty);
        $cart = $cartService->getCart();

        $this->dispatch(
            'toast',
            message: $result['message'],
            type: $result['success'] ? 'success' : 'error'
        );

        if ($result['success']) {
            $this->dispatch('cart-updated', totalItems: $cart['total_items']);
        }
    }

    public function buyNow(CartService $cartService): void
    {
        $result = $cartService->setExpressItem($this->selectedUnitId, $this->qty);

        if (! $result['success']) {
            $this->dispatch('toast', message: $result['message'], type: 'error');
            return;
        }

        $this->redirectRoute('checkout', ['mode' => 'express'], navigate: true);
    }

    public function getMaxUnitStock(): int
    {
        $unit = $this->product->units->firstWhere('id', $this->selectedUnitId);
        if (! $unit || $unit->conversion_qty <= 0) {
            return 0;
        }

        return (int) floor($this->product->stock_qty / $unit->conversion_qty);
    }

    public function render()
    {
        $selectedUnit = $this->product->units->firstWhere('id', $this->selectedUnitId)
            ?? $this->product->units->first();

        $availableStock = $this->getMaxUnitStock();

        return view('livewire.product-detail', [
            'selectedUnit' => $selectedUnit,
            'availableStock' => $availableStock,
        ]);
    }
}