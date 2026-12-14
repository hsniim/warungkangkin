<?php

namespace App\Livewire;

use App\Models\Order;
use App\Models\PaymentAccount;
use App\Models\Product;
use App\Models\Review;
use App\Models\StoreSetting;
use App\Services\CartService;
use App\Services\ImageOptimizerService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

class OrderDetail extends Component
{
      use WithFileUploads;

      #[Url(except: '')]
      public string $token = '';

      public Order $order;
      public $paymentProof = null;
      public bool $showCancelConfirmModal = false;
      public bool $hasAccess = false;

      public function mount(Order $order): void
      {
            $this->order = $order->load('items.product');
            $this->evaluateAccess();
      }

      private function evaluateAccess(): void
      {
            $allowedCodes = session('allowed_order_codes', []);
            $this->hasAccess = $this->order->isAccessibleBy(Auth::user(), $this->token, $allowedCodes);

            if ($this->hasAccess && ! in_array($this->order->order_code, $allowedCodes, true)) {
                  $allowedCodes[] = $this->order->order_code;
                  session(['allowed_order_codes' => array_slice($allowedCodes, -30)]);
            }

            if (! $this->hasAccess) {
                  abort(403, 'Akses nota ditolak. Gunakan tautan resmi nota Anda atau masuk ke akun pelanggan.');
            }
      }

      public function uploadProof(ImageOptimizerService $imageOptimizer): void
      {
            $this->evaluateAccess();

            $this->validate([
                  'paymentProof' => ['required', 'image', 'max:3072'],
            ], [
                  'paymentProof.required' => 'Pilih foto bukti pembayaran terlebih dahulu.',
                  'paymentProof.image' => 'File harus berupa gambar (JPG/PNG).',
                  'paymentProof.max' => 'Ukuran foto maksimal 3 MB.',
            ]);

            DB::transaction(function () use ($imageOptimizer) {
                  $freshOrder = Order::lockForUpdate()->findOrFail($this->order->id);

                  if ($freshOrder->order_status === 'cancelled') {
                        $this->dispatch('toast', message: 'Pesanan ini sudah dibatalkan.', type: 'error');
                        return;
                  }

                  if ($freshOrder->payment_proof_path) {
                        Storage::disk('public')->delete($freshOrder->payment_proof_path);
                  }

                  $path = $imageOptimizer->storeOptimized($this->paymentProof, 'payment-proofs', 1280, 78);

                  $freshOrder->update([
                        'payment_proof_path' => $path,
                        'payment_status' => 'waiting_verification',
                  ]);

                  $this->order = $freshOrder->fresh('items.product');
                  $this->paymentProof = null;

                  $this->dispatch('toast', message: 'Bukti pembayaran terkirim! Menunggu konfirmasi warung.', type: 'success');
            });
      }

      public function cancelByCustomer(): void
      {
            $this->evaluateAccess();
            $this->showCancelConfirmModal = false;

            $result = DB::transaction(function () {
                  $freshOrder = Order::with('items')->lockForUpdate()->findOrFail($this->order->id);

                  $canCancelCod = $freshOrder->payment_method === 'cod' && $freshOrder->order_status === 'confirmed';
                  $canCancelOnline = in_array($freshOrder->payment_method, ['qris', 'transfer'], true)
                        && $freshOrder->order_status === 'pending'
                        && $freshOrder->payment_status === 'unpaid';

                  if (! $canCancelCod && ! $canCancelOnline) {
                        return [
                              'ok' => false,
                              'msg' => 'Pesanan sudah diproses atau sedang diverifikasi pembayarannya, tidak dapat dibatalkan langsung.',
                        ];
                  }

                  foreach ($freshOrder->items as $item) {
                        if ($item->product_id) {
                              $restoreQty = $item->conversion_qty_snapshot * $item->qty;
                              $product = Product::lockForUpdate()->find($item->product_id);
                              if ($product) {
                                    $product->increment('stock_qty', $restoreQty);
                                    if ($product->sold_count >= $item->qty) {
                                          $product->decrement('sold_count', $item->qty);
                                    }
                                    $product->refresh();
                                    $product->recordStockLog('cancel_restore', $restoreQty, $freshOrder->order_code, 'Dibatalkan oleh pembeli');
                              }
                        }
                  }

                  $freshOrder->update([
                        'order_status' => 'cancelled',
                        'payment_status' => 'cancelled',
                  ]);

                  $this->order = $freshOrder->fresh('items.product');

                  return ['ok' => true, 'msg' => 'Pesanan berhasil dibatalkan dan stok dikembalikan.'];
            });

            $this->dispatch('toast', message: $result['msg'], type: $result['ok'] ? 'success' : 'error');
      }

      public function reorder(CartService $cartService): void
      {
            $this->evaluateAccess();

            $res = $cartService->reorderFromOrder($this->order);

            if (! $res['success']) {
                  $this->dispatch('toast', message: $res['message'], type: 'error');
                  return;
            }

            $this->dispatch('cart-updated', totalItems: $cartService->getCart()['total_items']);
            $this->dispatch('toast', message: $res['message'], type: 'success');
            $this->redirectRoute('home', navigate: true);
      }

      public function render()
      {
            $this->order->refresh()->load('items.product');

            $setting = StoreSetting::current();
            $qrisAccount = PaymentAccount::where('type', 'qris')->where('is_active', true)->first();
            $bankAccounts = PaymentAccount::where('type', 'transfer')->where('is_active', true)->get();

            $statusDisplay = match (true) {
                  $this->order->order_status === 'cancelled' => [
                        'label' => 'Dibatalkan',
                        'badge' => 'badge-error',
                        'desc' => 'Pesanan ini telah dibatalkan.',
                  ],
                  $this->order->order_status === 'completed' => [
                        'label' => 'Selesai Diambil',
                        'badge' => 'badge-success',
                        'desc' => 'Terima kasih sudah berbelanja di ' . $setting->store_name . '!',
                  ],
                  $this->order->order_status === 'ready_for_pickup' => [
                        'label' => 'Siap Diambil di Warung',
                        'badge' => 'badge-success',
                        'desc' => 'Belanjaan Anda sudah selesai dikemas dan siap diambil.',
                  ],
                  $this->order->order_status === 'packing' => [
                        'label' => 'Sedang Dikemas',
                        'badge' => 'badge-info',
                        'desc' => 'Pemilik warung sedang menyiapkan barang pesanan Anda.',
                  ],
                  $this->order->order_status === 'confirmed' => [
                        'label' => 'Diterima (Menunggu Dikemas)',
                        'badge' => 'badge-primary',
                        'desc' => 'Pesanan sudah masuk ke antrean warung.',
                  ],
                  $this->order->payment_status === 'waiting_verification' => [
                        'label' => 'Menunggu Konfirmasi Pembayaran',
                        'badge' => 'badge-info',
                        'desc' => 'Bukti pembayaran sudah diterima dan sedang dicek oleh pemilik warung.',
                  ],
                  default => [
                        'label' => 'Menunggu Pembayaran',
                        'badge' => 'badge-warning',
                        'desc' => 'Segera lakukan pembayaran dan unggah bukti sebelum batas waktu berakhir.',
                  ],
            };

            $canSelfCancel = ($this->order->payment_method === 'cod' && $this->order->order_status === 'confirmed')
                  || (in_array($this->order->payment_method, ['qris', 'transfer'], true)
                        && $this->order->order_status === 'pending'
                        && $this->order->payment_status === 'unpaid');

            $reviewedByProduct = $this->order->order_status === 'completed'
                  ? Review::where('order_id', $this->order->id)->get()->keyBy('product_id')
                  : collect();

            return view('livewire.order-detail', [
                  'storeSetting' => $setting,
                  'qrisAccount' => $qrisAccount,
                  'bankAccounts' => $bankAccounts,
                  'statusDisplay' => $statusDisplay,
                  'canSelfCancel' => $canSelfCancel,
                  'reviewedByProduct' => $reviewedByProduct,
            ]);
      }
}