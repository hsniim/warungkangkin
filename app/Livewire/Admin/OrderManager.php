<?php

namespace App\Livewire\Admin;

use App\Models\Order;
use App\Models\Product;
use App\Models\StoreSetting;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class OrderManager extends Component
{
    public string $statusFilter = 'active';
    public string $search = '';
    public ?string $previewProofUrl = null;

    // State Modal Konfirmasi Tengah Layar untuk Semua Aksi Vital Admin
    public bool $showConfirmModal = false;
    public string $confirmAction = ''; // toggle_store, verify_payment, ready_for_pickup, completed, cancel_order
    public ?int $confirmOrderId = null;
    public string $confirmTitle = '';
    public string $confirmMessage = '';
    public string $confirmHighlight = '';
    public string $confirmBtnLabel = 'Ya, Lanjutkan';
    public string $confirmBtnClass = 'btn-primary';

    public function askToggleManualClosed(): void
    {
        $setting = StoreSetting::current();
        $willClose = ! $setting->is_manually_closed;

        $this->confirmAction = 'toggle_store';
        $this->confirmOrderId = null;
        $this->confirmTitle = $willClose ? 'Tutup Sementara Warung?' : 'Buka Kembali Warung?';
        $this->confirmMessage = $willClose
            ? 'Pembeli tidak akan bisa membuat pesanan baru selama warung berstatus Tutup Sementara.'
            : 'Warung akan kembali dibuka dan pembeli dapat langsung membuat pesanan ambil di tempat.';
        $this->confirmHighlight = $willClose ? 'Status akan berubah menjadi: TUTUP SEMENTARA' : 'Status akan berubah menjadi: BUKA';
        $this->confirmBtnLabel = $willClose ? 'Ya, Tutup Sementara' : 'Ya, Buka Warung';
        $this->confirmBtnClass = $willClose ? 'btn-error text-error-content' : 'btn-success text-success-content';
        $this->showConfirmModal = true;
    }

    public function askVerifyPayment(int $orderId): void
    {
        $order = Order::findOrFail($orderId);

        $this->confirmAction = 'verify_payment';
        $this->confirmOrderId = $order->id;
        $this->confirmTitle = 'Konfirmasi Pembayaran Lunas?';
        $this->confirmMessage = "Pastikan dana transfer / QRIS dari {$order->customer_name} sudah benar-benar masuk ke rekening warung.";
        $this->confirmHighlight = "Nota {$order->order_code} · Rp " . number_format($order->total_amount, 0, ',', '.');
        $this->confirmBtnLabel = 'Ya, Tandai Lunas';
        $this->confirmBtnClass = 'btn-info text-info-content';
        $this->showConfirmModal = true;
    }

    public function askUpdateOrderStatus(int $orderId, string $nextStatus): void
    {
        $order = Order::findOrFail($orderId);

        if ($nextStatus === 'ready_for_pickup') {
            $this->confirmAction = 'ready_for_pickup';
            $this->confirmOrderId = $order->id;
            $this->confirmTitle = 'Tandai Pesanan Siap Diambil?';
            $this->confirmMessage = "Pastikan seluruh barang pesanan {$order->customer_name} sudah dikemas lengkap dan siap diserahkan.";
            $this->confirmHighlight = "Nota {$order->order_code} · Ambil: {$order->pickup_time_slot}";
            $this->confirmBtnLabel = 'Ya, Siap Diambil';
            $this->confirmBtnClass = 'btn-primary';
            $this->showConfirmModal = true;
        } elseif ($nextStatus === 'completed') {
            $this->confirmAction = 'completed';
            $this->confirmOrderId = $order->id;
            $this->confirmTitle = 'Konfirmasi Barang Sudah Diambil?';
            $this->confirmMessage = $order->payment_method === 'cod'
                ? "Pastikan barang sudah diterima {$order->customer_name} dan pembayaran tunai COD Rp " . number_format($order->total_amount, 0, ',', '.') . ' sudah diterima.'
                : "Pastikan barang belanjaan sudah diserahkan ke {$order->customer_name}. Setelah selesai, pembeli akan diarahkan memberi ulasan.";
            $this->confirmHighlight = "Nota {$order->order_code} · Total Rp " . number_format($order->total_amount, 0, ',', '.');
            $this->confirmBtnLabel = 'Ya, Selesai Diambil';
            $this->confirmBtnClass = 'btn-success text-success-content';
            $this->showConfirmModal = true;
        }
    }

    public function askCancelOrder(int $orderId): void
    {
        $order = Order::findOrFail($orderId);

        $this->confirmAction = 'cancel_order';
        $this->confirmOrderId = $order->id;
        $this->confirmTitle = "Batalkan Pesanan {$order->order_code}?";
        $this->confirmMessage = "Pesanan atas nama {$order->customer_name} akan dibatalkan dan seluruh stok barang di nota ini otomatis dikembalikan ke katalog.";
        $this->confirmHighlight = 'Aksi ini tidak dapat dibatalkan kembali.';
        $this->confirmBtnLabel = 'Ya, Batalkan Pesanan';
        $this->confirmBtnClass = 'btn-error text-error-content';
        $this->showConfirmModal = true;
    }

    public function executeConfirmedAction(): void
    {
        $action = $this->confirmAction;
        $orderId = $this->confirmOrderId;
        $this->showConfirmModal = false;

        if ($action === 'toggle_store') {
            $setting = StoreSetting::current();
            $setting->update(['is_manually_closed' => ! $setting->is_manually_closed]);
            $this->dispatch('toast', message: $setting->is_manually_closed ? 'Warung diatur Tutup Sementara.' : 'Warung dibuka kembali.', type: 'success');
            return;
        }

        if (! $orderId) {
            return;
        }

        if ($action === 'verify_payment') {
            $this->verifyPayment($orderId);
        } elseif ($action === 'ready_for_pickup') {
            $this->updateOrderStatus($orderId, 'ready_for_pickup');
        } elseif ($action === 'completed') {
            $this->updateOrderStatus($orderId, 'completed');
        } elseif ($action === 'cancel_order') {
            $this->cancelOrder($orderId);
        }
    }

    public function verifyPayment(int $orderId): void
    {
        DB::transaction(function () use ($orderId) {
            $order = Order::lockForUpdate()->findOrFail($orderId);
            if ($order->order_status === 'cancelled') {
                return;
            }

            $order->update([
                'payment_status' => 'paid',
                'order_status' => $order->order_status === 'pending' ? 'confirmed' : $order->order_status,
            ]);
        });

        $this->dispatch('toast', message: 'Pembayaran dikonfirmasi lunas!', type: 'success');
    }

    public function updateOrderStatus(int $orderId, string $nextStatus): void
    {
        $allowed = ['packing', 'ready_for_pickup', 'completed'];
        if (! in_array($nextStatus, $allowed, true)) {
            return;
        }

        DB::transaction(function () use ($orderId, $nextStatus) {
            $order = Order::lockForUpdate()->findOrFail($orderId);
            if ($order->order_status === 'cancelled') {
                return;
            }

            $updates = ['order_status' => $nextStatus];

            if ($nextStatus === 'completed' && $order->payment_method === 'cod') {
                $updates['payment_status'] = 'paid';
            }

            $order->update($updates);
        });

        $this->dispatch('toast', message: 'Status pesanan diperbarui.', type: 'success');
    }

    public function cancelOrder(int $orderId): void
    {
        DB::transaction(function () use ($orderId) {
            $order = Order::with('items')->lockForUpdate()->findOrFail($orderId);

            if ($order->order_status === 'cancelled') {
                return;
            }

            foreach ($order->items as $item) {
                if ($item->product_id) {
                    $restoreQty = $item->conversion_qty_snapshot * $item->qty;
                    $product = Product::lockForUpdate()->find($item->product_id);
                    if ($product) {
                        $product->increment('stock_qty', $restoreQty);
                        if ($product->sold_count >= $item->qty) {
                            $product->decrement('sold_count', $item->qty);
                        }
                        $product->refresh();
                        $product->recordStockLog('cancel_restore', $restoreQty, $order->order_code, 'Dibatalkan oleh admin warung');
                    }
                }
            }

            $order->update([
                'order_status' => 'cancelled',
                'payment_status' => 'cancelled',
            ]);
        });

        $this->dispatch('toast', message: 'Pesanan dibatalkan & stok barang dikembalikan.', type: 'success');
    }

    public function render()
    {
        $setting = StoreSetting::current();

        $orders = Order::with('items')
            ->when($this->statusFilter === 'active', fn($q) => $q->whereIn('order_status', ['pending', 'confirmed', 'packing', 'ready_for_pickup']))
            ->when($this->statusFilter === 'completed', fn($q) => $q->where('order_status', 'completed'))
            ->when($this->statusFilter === 'cancelled', fn($q) => $q->where('order_status', 'cancelled'))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(fn($sub) => $sub->where('order_code', 'like', $term)
                    ->orWhere('customer_name', 'like', $term)
                    ->orWhere('customer_phone', 'like', $term));
            })
            ->latest()
            ->limit(50)
            ->get();

        $activeCount = Order::whereIn('order_status', ['pending', 'confirmed', 'packing', 'ready_for_pickup'])->count();
        $waitingPaymentCount = Order::where('payment_status', 'waiting_verification')->where('order_status', '!=', 'cancelled')->count();
        $todayRevenue = Order::whereDate('created_at', now('Asia/Jakarta')->toDateString())
            ->where('order_status', '!=', 'cancelled')
            ->where('payment_status', 'paid')
            ->sum('total_amount');

        $lowStockCount = Product::whereColumn('stock_qty', '<=', 'min_stock_alert')->count();

        return view('livewire.admin.order-manager', [
            'orders' => $orders,
            'storeSetting' => $setting,
            'activeCount' => $activeCount,
            'waitingPaymentCount' => $waitingPaymentCount,
            'todayRevenue' => $todayRevenue,
            'lowStockCount' => $lowStockCount,
        ]);
    }
}