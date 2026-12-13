<?php

namespace App\Livewire\Admin;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.admin')]
class SalesReport extends Component
{
      use WithPagination;

      public string $period = 'today'; // today, 7days, 30days, all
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
                  ->latest('updated_at')
                  ->get();

            $filename = 'laporan-bukti-penjualan-' . $this->period . '-' . now('Asia/Jakarta')->format('Ymd-His') . '.csv';

            return response()->streamDownload(function () use ($orders) {
                  $handle = fopen('php://output', 'w');
                  // Tambahkan BOM UTF-8 agar Excel langsung terbaca rapi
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

                        fputcsv($handle, [
                              $order->order_code,
                              $order->created_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                              $order->updated_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                              $order->customer_name,
                              $order->customer_phone,
                              $order->pickup_time_slot,
                              strtoupper($order->payment_method),
                              strtoupper($order->payment_status),
                              $itemsText,
                              $order->notes ?? '-',
                              (int) $order->total_amount,
                              $order->payment_proof_path ? url('/storage/' . ltrim($order->payment_proof_path, '/')) : 'Tunai / Tanpa Lampiran',
                        ]);
                  }

                  fclose($handle);
            }, $filename, [
                  'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
      }

      private function baseCompletedOrdersQuery()
      {
            $now = now('Asia/Jakarta');

            return Order::where('order_status', 'completed')
                  ->when($this->period === 'today', fn($q) => $q->whereDate('updated_at', $now->toDateString()))
                  ->when($this->period === '7days', fn($q) => $q->where('updated_at', '>=', $now->copy()->subDays(6)->startOfDay()))
                  ->when($this->period === '30days', fn($q) => $q->where('updated_at', '>=', $now->copy()->subDays(29)->startOfDay()))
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

            // Log Transaksi Detail Lengkap (Paginated)
            $detailedTransactions = (clone $baseQuery)
                  ->with('items')
                  ->latest('updated_at')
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