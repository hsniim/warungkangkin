<?php

namespace App\Livewire\Admin;

use App\Models\Order;
use App\Models\Product;
use App\Models\StoreSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class OrderManager extends Component
{
    public string $statusFilter = 'active';
    public string $search = '';
    public ?int $inspectingOrderId = null;

    public function setFilter(string $filter): void
    {
        $this->statusFilter = $filter;
    }

    public function toggleStoreOpen(): void
    {
        $setting = StoreSetting::first();

        if ($setting) {
            $setting->update(['is_open' => ! $setting->is_open]);
            StoreSetting::clearCache();

            $msg = $setting->is_open
                ? 'Status warung diubah ke BUKA.'
                : 'Status warung diubah ke TUTUP SEMENTARA.';

            $this->dispatch('toast', message: $msg, type: 'success');
        }
    }

    public function inspectProof(int $orderId): void
    {
        $this->inspectingOrderId = $orderId;
    }

    public function closeProof(): void
    {
        $this->inspectingOrderId = null;
    }

    public function verifyPayment(int $orderId): void
    {
        $result = DB::transaction(function () use ($orderId) {
            $order = Order::lockForUpdate()->findOrFail($orderId);

            if ($order->order_status === 'cancelled') {
                return ['ok' => false, 'msg' => 'Pesanan ini sudah dibatalkan dari perangkat lain.'];
            }

            if ($order->payment_status === 'paid') {
                return ['ok' => false, 'msg' => 'Pembayaran pesanan ini sudah berstatus Lunas.'];
            }

            $order->update([
                'payment_status' => 'paid',
                'order_status' => $order->order_status === 'pending' ? 'confirmed' : $order->order_status,
            ]);

            return ['ok' => true, 'msg' => "Pembayaran {$order->order_code} dikonfirmasi Lunas."];
        });

        $this->inspectingOrderId = null;
        $this->dispatch('toast', message: $result['msg'], type: $result['ok'] ? 'success' : 'error');
    }

    public function updateOrderStatus(int $orderId, string $nextStatus): void
    {
        $allowed = ['confirmed', 'packing', 'ready_for_pickup', 'completed'];

        if (! in_array($nextStatus, $allowed, true)) {
            return;
        }

        $result = DB::transaction(function () use ($orderId, $nextStatus) {
            $order = Order::lockForUpdate()->findOrFail($orderId);

            if ($order->order_status === 'cancelled') {
                return ['ok' => false, 'msg' => 'Pesanan yang sudah dibatalkan tidak dapat diubah.'];
            }

            if ($order->order_status === $nextStatus) {
                return ['ok' => false, 'msg' => 'Status pesanan sudah diperbarui sebelumnya.'];
            }

            // Pengunci Human Error: pesanan non-tunai wajib Lunas sebelum boleh Selesai Diambil
            if ($nextStatus === 'completed' && $order->payment_method !== 'cod' && $order->payment_status !== 'paid') {
                return [
                    'ok' => false,
                    'msg' => 'Pesanan non-tunai belum Lunas! Konfirmasi pembayaran terlebih dahulu sebelum menyelesaikan pesanan.',
                ];
            }

            $updates = ['order_status' => $nextStatus];

            if ($nextStatus === 'completed' && $order->payment_method === 'cod') {
                $updates['payment_status'] = 'paid';
            }

            $order->update($updates);

            return ['ok' => true, 'msg' => "Status {$order->order_code} diperbarui."];
        });

        $this->dispatch('toast', message: $result['msg'], type: $result['ok'] ? 'success' : 'error');
    }

    public function cancelOrder(int $orderId): void
    {
        $result = DB::transaction(function () use ($orderId) {
            $order = Order::with('items')->lockForUpdate()->findOrFail($orderId);

            if ($order->order_status === 'cancelled') {
                return ['ok' => false, 'msg' => 'Pesanan ini sudah dibatalkan sebelumnya.'];
            }

            if ($order->order_status === 'completed') {
                return ['ok' => false, 'msg' => 'Pesanan yang sudah selesai diambil tidak dapat dibatalkan.'];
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
                        $product->recordStockLog('cancel_restore', $restoreQty, $order->order_code, 'Dibatalkan oleh admin');
                    }
                }
            }

            $order->update([
                'order_status' => 'cancelled',
                'payment_status' => 'cancelled',
            ]);

            return ['ok' => true, 'msg' => 'Pesanan dibatalkan & stok barang dikembalikan.'];
        });

        $this->inspectingOrderId = null;
        $this->dispatch('toast', message: $result['msg'], type: $result['ok'] ? 'success' : 'error');
    }

    public function render()
    {
        $setting = StoreSetting::current();
        $nowWib = Carbon::now('Asia/Jakarta');
        $todayStartUtc = $nowWib->copy()->startOfDay()->utc();

        // Ringkasan Tutup Kasir Harian (Pesanan Selesai Hari Ini)
        $todayCompleted = Order::where('order_status', 'completed')
            ->where('updated_at', '>=', $todayStartUtc)
            ->get(['payment_method', 'total_amount']);

        $dailySummary = [
            'count' => $todayCompleted->count(),
            'cash' => (float) $todayCompleted->where('payment_method', 'cod')->sum('total_amount'),
            'non_cash' => (float) $todayCompleted->whereIn('payment_method', ['qris', 'transfer'])->sum('total_amount'),
            'total' => (float) $todayCompleted->sum('total_amount'),
        ];

        $counts = [
            'waiting_verification' => Order::where('payment_status', 'waiting_verification')
                ->where('order_status', '!=', 'cancelled')
                ->count(),
            'to_pack' => Order::whereIn('order_status', ['confirmed', 'packing'])->count(),
            'ready' => Order::where('order_status', 'ready_for_pickup')->count(),
        ];

        $orders = Order::with('items')
            ->when($this->statusFilter === 'active', function ($q) {
                $q->whereNotIn('order_status', ['completed', 'cancelled']);
            })
            ->when($this->statusFilter === 'waiting_verification', function ($q) {
                $q->where('payment_status', 'waiting_verification')
                    ->where('order_status', '!=', 'cancelled');
            })
            ->when(in_array($this->statusFilter, ['confirmed', 'packing', 'ready_for_pickup', 'completed', 'cancelled'], true), function ($q) {
                $q->where('order_status', $this->statusFilter);
            })
            ->when(trim($this->search) !== '', function ($q) {
                $kw = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($kw) {
                    $sub->where('order_code', 'like', $kw)
                        ->orWhere('customer_name', 'like', $kw)
                        ->orWhere('customer_phone', 'like', $kw);
                });
            })
            ->latest()
            ->limit(40)
            ->get();

        $inspectingOrder = $this->inspectingOrderId
            ? Order::find($this->inspectingOrderId)
            : null;

        return view('livewire.admin.order-manager', [
            'orders' => $orders,
            'counts' => $counts,
            'dailySummary' => $dailySummary,
            'inspectingOrder' => $inspectingOrder,
            'storeSetting' => $setting,
            'nowWib' => $nowWib,
        ]);
    }
}