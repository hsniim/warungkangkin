<?php

namespace App\Livewire\Admin;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.admin')]
class SalesReport extends Component
{
      use WithPagination;

      public string $period = 'today';
      public string $search = '';
      public string $paymentFilter = 'all';
      public ?string $previewProofUrl = null;

      public function updatedSearch(): void
      {
            $this->resetPage();
      }

      public function updatedPeriod(): void
      {
            $this->resetPage();
      }

      public function updatedPaymentFilter(): void
      {
            $this->resetPage();
      }

      public function exportCsv(): StreamedResponse
      {
            $orders = $this->baseCompletedOrdersQuery()
                  ->with('items')
                  ->orderByRaw('COALESCE(completed_at, updated_at) DESC')
                  ->get();

            $filename = 'laporan-bukti-penjualan-' . $this->period . '-' . now('Asia/Jakarta')->format('Ymd-His') . '.csv';

            return response()->streamDownload(function () use ($orders) {
                  $handle = fopen('php://output', 'w');
                  fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

                  fputcsv($handle, [
                        'Kode Nota',
                        'Waktu Pesan (WIB)',
                        'Waktu Selesai Diambil (WIB)',
                        'Nama Pembeli',
                        'Nomor WhatsApp',
                        'Slot Pengambilan',
                        'Metode Pembayaran',
                        'Status Bayar',
                        'Rincian Barang',
                        'Catatan Pembeli',
                        'Total Nominal (Rp)',
                        'Lampiran Bukti Bayar',
                  ]);

                  foreach ($orders as $order) {
                        $itemsText = $order->items->map(function ($item) {
                              return "{$item->qty}x {$item->product_name_snapshot} ({$item->unit_name_snapshot} @ Rp " . number_format($item->unit_price, 0, ',', '.') . ')';
                        })->implode(' | ');

                        $completedTime = $order->completed_at ?? $order->updated_at;

                        fputcsv($handle, [
                              $this->sanitizeCsvCell($order->order_code),
                              $order->created_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                              $completedTime->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                              $this->sanitizeCsvCell($order->customer_name),
                              $this->sanitizeCsvCell($order->customer_phone),
                              $this->sanitizeCsvCell($order->pickup_time_slot),
                              strtoupper($order->payment_method),
                              strtoupper($order->payment_status),
                              $this->sanitizeCsvCell($itemsText),
                              $this->sanitizeCsvCell($order->notes ?? '-'),
                              (int) $order->total_amount,
                              $order->payment_proof_path ? route('orders.payment-proof', ['order' => $order->order_code]) : 'Tunai / Tanpa Lampiran',
                        ]);
                  }

                  fclose($handle);
            }, $filename, [
                  'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
      }

      private function sanitizeCsvCell(mixed $value): string
      {
            $str = (string) $value;
            if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
                  return "'" . $str;
            }

            return $str;
      }

      private function baseCompletedOrdersQuery()
      {
            $now = now('Asia/Jakarta');

            return Order::where('order_status', 'completed')
                  ->when($this->period === 'today', fn($q) => $q->whereDate(DB::raw('COALESCE(completed_at, updated_at)'), $now->toDateString()))
                  ->when($this->period === '7days', fn($q) => $q->where(DB::raw('COALESCE(completed_at, updated_at)'), '>=', $now->copy()->subDays(6)->startOfDay()))
                  ->when($this->period === '30days', fn($q) => $q->where(DB::raw('COALESCE(completed_at, updated_at)'), '>=', $now->copy()->subDays(29)->startOfDay()))
                  ->when($this->paymentFilter !== 'all', fn($q) => $q->where('payment_method', $this->paymentFilter))
                  ->when(trim($this->search) !== '', function ($q) {
                        $term = '%' . trim($this->search) . '%';
                        $q->where(fn($sub) => $sub->where('order_code', 'like', $term)
                              ->orWhere('customer_name', 'like', $term)
                              ->orWhere('customer_phone', 'like', $term));
                  });
      }

      public function render()
      {
            $baseQuery = $this->baseCompletedOrdersQuery();

            $totalRevenue = (clone $baseQuery)->sum('total_amount');
            $totalOrders = (clone $baseQuery)->count();
            $averageOrder = $totalOrders > 0 ? ($totalRevenue / $totalOrders) : 0;

            $paymentBreakdown = (clone $baseQuery)
                  ->select('payment_method', DB::raw('COUNT(*) as total_orders'), DB::raw('SUM(total_amount) as revenue'))
                  ->groupBy('payment_method')
                  ->get();

            $orderIdsSubquery = (clone $baseQuery)->select('id');

            $topProducts = DB::table('order_items')
                  ->whereIn('order_id', $orderIdsSubquery)
                  ->select(
                        'product_name_snapshot',
                        'unit_name_snapshot',
                        DB::raw('SUM(qty) as total_qty'),
                        DB::raw('SUM(subtotal) as total_sales')
                  )
                  ->groupBy('product_name_snapshot', 'unit_name_snapshot')
                  ->orderByDesc('total_sales')
                  ->limit(10)
                  ->get();

            $detailedTransactions = (clone $baseQuery)
                  ->with('items')
                  ->orderByRaw('COALESCE(completed_at, updated_at) DESC')
                  ->paginate(15);

            return view('livewire.admin.sales-report', [
                  'totalRevenue' => $totalRevenue,
                  'totalOrders' => $totalOrders,
                  'averageOrder' => $averageOrder,
                  'paymentBreakdown' => $paymentBreakdown,
                  'topProducts' => $topProducts,
                  'detailedTransactions' => $detailedTransactions,
            ]);
      }
}