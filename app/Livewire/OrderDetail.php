<?php

namespace App\Livewire;

use App\Models\Order;
use App\Models\PaymentAccount;
use App\Models\Review;
use App\Models\StoreSetting;
use App\Services\CartService;
use Livewire\Component;
use Livewire\WithFileUploads;

class OrderDetail extends Component
{
      use WithFileUploads;

      public Order $order;
      public $paymentProof;
      public array $reviewInputs = [];

      public function mount(Order $order): void
      {
            $this->order = $order->load(['items', 'reviews']);
            $this->prepareReviewForms();
      }

      public function uploadProof(): void
      {
            $this->validate([
                  'paymentProof' => ['required', 'image', 'max:3072'],
            ], [
                  'paymentProof.required' => 'Pilih foto bukti transfer/QRIS terlebih dahulu.',
                  'paymentProof.image' => 'File harus berupa gambar (JPG, PNG, atau WebP).',
                  'paymentProof.max' => 'Ukuran gambar maksimal 3 MB.',
            ]);

            $path = $this->paymentProof->store('payment-proofs', 'public');

            $this->order->update([
                  'payment_proof_path' => $path,
                  'payment_status' => 'waiting_verification',
            ]);

            $this->reset('paymentProof');
            $this->order->refresh();

            $this->dispatch('toast', message: 'Bukti pembayaran berhasil dikirim!', type: 'success');
      }

      public function submitReview(int $productId): void
      {
            if ($this->order->order_status !== 'completed') {
                  $this->dispatch('toast', message: 'Ulasan hanya dapat diberikan setelah pesanan selesai diambil.', type: 'error');
                  return;
            }

            if (! $this->order->items->contains('product_id', $productId)) {
                  return;
            }

            $this->validate([
                  "reviewInputs.{$productId}.rating" => ['required', 'integer', 'min:1', 'max:5'],
                  "reviewInputs.{$productId}.comment" => ['nullable', 'string', 'max:500'],
            ]);

            $input = $this->reviewInputs[$productId];

            Review::updateOrCreate(
                  [
                        'order_id' => $this->order->id,
                        'product_id' => $productId,
                  ],
                  [
                        'customer_name' => $this->order->customer_name,
                        'rating' => (int) $input['rating'],
                        'comment' => ! empty($input['comment']) ? trim($input['comment']) : null,
                  ]
            );

            $this->order->load('reviews');
            unset($this->reviewInputs[$productId]);

            $this->dispatch('toast', message: 'Terima kasih! Ulasan Anda berhasil disimpan.', type: 'success');
      }

      public function reorder(CartService $cartService): void
      {
            $result = $cartService->reorderFromOrder($this->order);
            $cart = $cartService->getCart();

            $this->dispatch(
                  'toast',
                  message: $result['message'],
                  type: $result['success'] ? 'success' : 'error'
            );

            if ($result['success']) {
                  $this->dispatch('cart-updated', totalItems: $cart['total_items']);
                  $this->dispatch('open-cart');
            }
      }

      private function prepareReviewForms(): void
      {
            foreach ($this->order->items as $item) {
                  if ($item->product_id && ! $this->order->reviews->contains('product_id', $item->product_id)) {
                        $this->reviewInputs[$item->product_id] = [
                              'rating' => 5,
                              'comment' => '',
                        ];
                  }
            }
      }

      public function render()
      {
            $paymentAccounts = PaymentAccount::where('is_active', true)
                  ->where('type', $this->order->payment_method)
                  ->get();

            return view('livewire.order-detail', [
                  'paymentAccounts' => $paymentAccounts,
                  'storeSetting' => StoreSetting::current(),
            ]);
      }
}