<?php

namespace App\Livewire\Admin;

use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class SalesReport extends Component
{
      public string $period = 'month'; // today, week, month, year, custom_month
      public string $selectedMonth = '';
      public int $selectedYear = 0;

      public function mount(): void
      {
            $nowWib = Carbon::now('Asia/Jakarta');
            $this->selectedMonth = $nowWib->format('Y-m');
            $this->selectedYear = (int) $nowWib->format('Y');
      }

      public function setPeriod(string $period): void
      {
            $this->period = $period;
      }

      private function getDateRange(): array
      {
            $nowWib = Carbon::now('Asia/Jakarta');

            return match ($this->period) {
                  'today' => [
                        'start' => $nowWib->copy()->startOfDay(),
                        'end' => $nowWib->copy()->endOfDay(),
                        'label' => 'Hari Ini (' . $nowWib->format('d M Y') . ')',
                        'group_by' => 'day',
                  ],
                  'week' => [
                        'start' => $nowWib->copy()->subDays(6)->startOfDay(),
                        'end' => $nowWib->copy()->endOfDay(),
                        'label' => '7 Hari Terakhir',
                        'group_by' => 'day',
                  ],
                  'year' => [
                        'start' => Carbon::create($this->selectedYear, 1, 1, 0, 0, 0, 'Asia/Jakarta')->startOfYear(),
                        'end' => Carbon::create($this->selectedYear, 12, 31, 23, 59, 59, 'Asia/Jakarta')->endOfYear(),
                        'label' => 'Tahun ' . $this->selectedYear,
                        'group_by' => 'month',
                  ],
                  'custom_month' => (function () use ($nowWib) {
                        $parsed = preg_match('/^\d{4}-\d{2}$/', $this->selectedMonth)
                              ? Carbon::createFromFormat('Y-m', $this->selectedMonth, 'Asia/Jakarta')
                              : $nowWib->copy();

                        return [
                              'start' => $parsed->copy()->startOfMonth(),
                              'end' => $parsed->copy()->endOfMonth(),
                              'label' => 'Bulan ' . $parsed->translatedFormat('F Y'),
                              'group_by' => 'day',
                        ];
                  })(),
                  default => [
                        'start' => $nowWib->copy()->startOfMonth(),
                        'end' => $nowWib->copy()->endOfMonth(),
                        'label' => 'Bulan Ini (' . $nowWib->format('M Y') . ')',
                        'group_by' => 'day',
                  ],
            };
      }

      public function exportCsv()
      {
            $range = $this->getDateRange();
            $startUtc = $range['start']->copy()->utc();
            $endUtc = $range['end']->copy()->utc();

            $orders = Order::with('items')
                  ->where('order_status', 'completed')
                  ->whereBetween('updated_at', [$startUtc, $endUtc])
                  ->orderBy('updated_at')
                  ->get();

            $filename = 'laporan-warungkangkin-' . $range['start']->format('Ymd') . '-' . $range['end']->format('Ymd') . '.csv';

            return response()->streamDownload(function () use ($orders) {
                  $out = fopen('php://output', 'w');
                  // BOM UTF-8 agar rapi saat dibuka di Microsoft Excel
                  fwrite($out, "\xEF\xBB\xBF");
                  fputcsv($out, ['Kode Nota', 'Tanggal Selesai (WIB)', 'Nama Pembeli', 'No WA', 'Metode Bayar', 'Rincian Barang', 'Total (Rp)']);

                  foreach ($orders as $order) {
                        $itemsText = $order->items->map(fn($i) => "{$i->qty}x {$i->product_name_snapshot} ({$i->unit_name_snapshot})")->implode('; ');
                        fputcsv($out, [
                              $order->order_code,
                              $order->updated_at->timezone('Asia/Jakarta')->format('Y-m-d H:i'),
                              $order->customer_name,
                              $order->customer_phone,
                              strtoupper($order->payment_method),
                              $itemsText,
                              (int) $order->total_amount,
                        ]);
                  }

                  fclose($out);
            }, $filename, [
                  'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
      }

      public function render()
      {
            $range = $this->getDateRange();
            $startUtc = $range['start']->copy()->utc();
            $endUtc = $range['end']->copy()->utc();

            $completedOrders = Order::where('order_status', 'completed')
                  ->whereBetween('updated_at', [$startUtc, $endUtc])
                  ->get(['id', 'order_code', 'customer_name', 'payment_method', 'total_amount', 'updated_at']);

            $cancelledCount = Order::where('order_status', 'cancelled')
                  ->whereBetween('updated_at', [$startUtc, $endUtc])
                  ->count();

            $totalOmzet = (float) $completedOrders->sum('total_amount');
            $totalCount = $completedOrders->count();

            $summary = [
                  'omzet' => $totalOmzet,
                  'count' => $totalCount,
                  'avg' => $totalCount > 0 ? ($totalOmzet / $totalCount) : 0,
                  'cancelled' => $cancelledCount,
                  'cod' => (float) $completedOrders->where('payment_method', 'cod')->sum('total_amount'),
                  'qris' => (float) $completedOrders->where('payment_method', 'qris')->sum('total_amount'),
                  'transfer' => (float) $completedOrders->where('payment_method', 'transfer')->sum('total_amount'),
            ];

            // Rincian per Tanggal atau per Bulan
            $breakdown = $completedOrders
                  ->groupBy(function ($ord) use ($range) {
                        $dt = $ord->updated_at->timezone('Asia/Jakarta');
                        return $range['group_by'] === 'month' ? $dt->format('Y-m') : $dt->format('Y-m-d');
                  })
                  ->map(function ($group, $key) use ($range) {
                        $dt = $range['group_by'] === 'month'
                              ? Carbon::createFromFormat('Y-m', $key, 'Asia/Jakarta')
                              : Carbon::createFromFormat('Y-m-d', $key, 'Asia/Jakarta');

                        return [
                              'label' => $range['group_by'] === 'month' ? $dt->format('F Y') : $dt->format('d M Y'),
                              'count' => $group->count(),
                              'total' => (float) $group->sum('total_amount'),
                        ];
                  })
                  ->sortKeysDesc();

            // Top 10 Produk Terlaris pada Periode Ini
            $topProducts = OrderItem::select(
                  'product_name_snapshot',
                  'unit_name_snapshot',
                  DB::raw('SUM(qty) as total_qty'),
                  DB::raw('SUM(subtotal) as total_sales')
            )
                  ->whereHas('order', function ($q) use ($startUtc, $endUtc) {
                        $q->where('order_status', 'completed')
                              ->whereBetween('updated_at', [$startUtc, $endUtc]);
                  })
                  ->groupBy('product_name_snapshot', 'unit_name_snapshot')
                  ->orderByDesc('total_sales')
                  ->limit(10)
                  ->get();

            return view('livewire.admin.sales-report', [
                  'range' => $range,
                  'summary' => $summary,
                  'breakdown' => $breakdown,
                  'topProducts' => $topProducts,
            ]);
      }
}