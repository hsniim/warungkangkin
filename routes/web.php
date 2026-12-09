<?php

use App\Livewire\Checkout;
use App\Livewire\OrderDetail;
use App\Livewire\OrderHistory;
use App\Livewire\Storefront;
use Illuminate\Support\Facades\Route;

Route::get('/', Storefront::class)->name('home');
Route::get('/checkout', Checkout::class)->name('checkout');
Route::get('/pesanan', OrderHistory::class)->name('orders.index');
Route::get('/pesanan/{order:order_code}', OrderDetail::class)->name('orders.show');