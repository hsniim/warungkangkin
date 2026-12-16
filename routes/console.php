<?php

use App\Services\OrderService;
use Illuminate\Support\Facades\Schedule;

// Batalkan pesanan QRIS/transfer yang melewati batas waktu bayar (stok dikembalikan)
Schedule::call(function (OrderService $orderService) {
      $orderService->cancelExpiredOrdersIfNeeded();
})->name('cancel-expired-orders')->everyFiveMinutes()->withoutOverlapping();

// Tandai pesanan COD yang terlambat diambil dan batalkan otomatis bila melewati tenggang
Schedule::command('warung:process-overdue-cod')
      ->everyTenMinutes()
      ->withoutOverlapping();

// Pantau kesehatan gateway WhatsApp
Schedule::command('warung:wa-health')
      ->everyFiveMinutes()
      ->withoutOverlapping();

// Pembersihan harian (di luar jam ramai)
Schedule::command('app:prune-old-data')
      ->dailyAt('03:30')
      ->timezone('Asia/Jakarta')
      ->withoutOverlapping();

Schedule::command('warung:anonymize-pdp')
      ->dailyAt('03:45')
      ->timezone('Asia/Jakarta')
      ->withoutOverlapping();

Schedule::command('warung:backup --keep=14')
      ->dailyAt('02:30')
      ->timezone('Asia/Jakarta')
      ->withoutOverlapping();