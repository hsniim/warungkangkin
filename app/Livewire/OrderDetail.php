<?php

namespace App\Livewire;

use App\Actions\CancelOrderAction;
use App\Models\Order;
use App\Models\PaymentAccount;
use App\Models\Review;
use App\Models\StoreSetting;
use App\Services\CartService;
use App\Services\ActiveOrderService;
use App\Services\ImageOptimizerService;
use App\Services\OrderService;
use App\Support\BackLink;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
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

      #[Locked]
      public bool $backSmart = true;

      public function mount(Order $order): void
      {
            $this->order = $order->load('items.product');
            $this->backSmart = BackLink::historySafe();
            $this->evaluateAccess();
      }

      private function evaluateAccess(): void
      {
            $tracker = app(ActiveOrderService::class);
            $allowedCodes = $tracker->deviceCodes();
            $this->hasAccess = $this->order->isAccessibleBy(Auth::user(), $this->token, $allowedCodes);

            // Pesanan yang dibuka lewat tautan sah dicatat di perangkat ini (sesi + cookie), kecuali oleh admin
            if ($this->hasAccess && ! Auth::user()?->isAdmin() && ! in_array($this->order->order_code, $allowedCodes, true)) {
                  $tracker->remember($this->order->order_code);
            }

            if (! $this->hasAccess) {
                  abort(403, 'Akses nota ditolak. Gunakan tautan resmi nota Anda atau masuk ke akun pelanggan.');
            }
      }

      public function uploadProof(ImageOptimizerService $imageOptimizer): void
      {
            $this->evaluateAccess();

            // Batas waktu bayar ditegakkan di sini juga, tidak menunggu penjadwal
            app(OrderService::class)->cancelExpiredOrders($this->order->id);
            $this->order->refresh();

            if ($this->order->order_status === 'cancelled') {
                  $this->paymentProof = null;
                  $this->dispatch('toast', message: 'Waktu pembayaran habis, pesanan dibatalkan otomatis.', type: 'error');
                  return;
            }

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

                  $freshOrder->deleteProofFile();

                  // Bukti bayar bersifat pribadi: simpan di disk privat, disajikan lewat route berizin
                  $path = $imageOptimizer->storeOptimized($this->paymentProof, 'payment-proofs', 1280, 78, 'local');

                  $freshOrder->update([
                        'payment_proof_path' => $path,
                        'payment_proof_disk' => 'local',
                        'payment_status' => 'waiting_verification',
                  ]);

                  $this->order = $freshOrder->fresh('items.product');
                  $this->paymentProof = null;

                  $this->dispatch('toast', message: 'Bukti pembayaran terkirim! Menunggu konfirmasi warung.', type: 'success');
            });
      }

      public function cancelByCustomer(?CancelOrderAction $cancelOrder = null): void
      {
            $this->evaluateAccess();
            $this->showCancelConfirmModal = false;

            $cancelOrder ??= app(CancelOrderAction::class);
            $result = $cancelOrder->execute($this->order->id, 'customer');

            if ($result['ok'] && isset($result['order'])) {
                  $this->order = $result['order'];
            }

            $this->dispatch('toast', message: $result['message'], type: $result['ok'] ? 'success' : 'error');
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
            app(OrderService::class)->cancelExpiredOrders($this->order->id);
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