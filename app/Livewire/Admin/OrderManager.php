<?php

namespace App\Livewire\Admin;

use App\Models\Order;
use App\Models\Product;
use App\Models\StoreSetting;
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
        $order = Order::findOrFail($orderId);

        if ($order->order_status === 'cancelled') {
            $this->dispatch('toast', message: 'Pesanan sudah dibatalkan.', type: 'error');
            return;
        }

        $order->update([
            'payment_status' => 'paid',
            'order_status' => $order->order_status === 'pending' ? 'confirmed' : $order->order_status,
        ]);

        $this->inspectingOrderId = null;
        $this->dispatch('toast', message: "Pembayaran {$order->order_code} dikonfirmasi Lunas.", type: 'success');
    }

    public function updateOrderStatus(int $orderId, string $nextStatus): void
    {
        $allowed = ['confirmed', 'packing', 'ready_for_pickup', 'completed'];

        if (! in_array($nextStatus, $allowed, true)) {
            return;
        }

        $order = Order::findOrFail($orderId);

        if ($order->order_status === 'cancelled') {
            $this->dispatch('toast', message: 'Pesanan yang dibatalkan tidak dapat diubah.', type: 'error');
            return;
        }

        $updates = ['order_status' => $nextStatus];

        if ($nextStatus === 'completed' && $order->payment_method === 'cod') {
            $updates['payment_status'] = 'paid';
        }

        $order->update($updates);
        $this->dispatch('toast', message: "Status {$order->order_code} diperbarui.", type: 'success');
    }

    public function cancelOrder(int $orderId): void
    {
        DB::transaction(function () use ($orderId) {
            $order = Order::with('items')->lockForUpdate()->findOrFail($orderId);

            if (in_array($order->order_status, ['cancelled', 'completed'], true)) {
                return;
            }

            foreach ($order->items as $item) {
                if ($item->product_id) {
                    $restoreQty = $item->conversion_qty_snapshot * $item->qty;
                    Product::where('id', $item->product_id)->increment('stock_qty', $restoreQty);
                    Product::where('id', $item->product_id)
                        ->where('sold_count', '>=', $item->qty)
                        ->decrement('sold_count', $item->qty);
                }
            }

            $order->update([
                'order_status' => 'cancelled',
                'payment_status' => 'cancelled',
            ]);
        });

        $this->inspectingOrderId = null;
        $this->dispatch('toast', message: 'Pesanan dibatalkan & stok barang dikembalikan.', type: 'success');
    }

    public function render()
    {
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
            'inspectingOrder' => $inspectingOrder,
            'storeSetting' => StoreSetting::current(),
        ]);
    }
}