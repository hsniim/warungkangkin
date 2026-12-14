<?php

use App\Services\OrderService;
use Illuminate\Support\Facades\Schedule;

Schedule::call(function (OrderService $orderService) {
      $orderService->cancelExpiredOrdersIfNeeded();
})->name('cancel-expired-orders')->everyFiveMinutes()->withoutOverlapping();

Schedule::command('warung:backup --keep=14')
      ->dailyAt('02:30')
      ->timezone('Asia/Jakarta')
      ->withoutOverlapping();