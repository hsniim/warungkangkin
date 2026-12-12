<?php

use App\Livewire\Admin\OrderManager;
use App\Livewire\Admin\PaymentSettings;
use App\Livewire\Admin\ProductManager;
use App\Livewire\Admin\StoreSettings;
use App\Livewire\Auth\Login;
use App\Livewire\Checkout;
use App\Livewire\OrderDetail;
use App\Livewire\OrderHistory;
use App\Livewire\ProductDetail;
use App\Livewire\Storefront;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schedule;

Schedule::command('orders:cancel-expired')->everyFiveMinutes();
Schedule::command('db:backup')->dailyAt('02:00');

// Halaman Pelanggan
Route::get('/', Storefront::class)->name('home');
Route::get('/produk/{product:slug}', ProductDetail::class)->name('products.show');
Route::get('/checkout', Checkout::class)->name('checkout');
Route::get('/pesanan', OrderHistory::class)->name('orders.index');
Route::get('/pesanan/{order:order_code}', OrderDetail::class)->name('orders.show');

// Autentikasi Admin
Route::get('/login', Login::class)->name('login');
Route::post('/logout', function (Request $request) {
      Auth::logout();
      $request->session()->invalidate();
      $request->session()->regenerateToken();

      return redirect()->route('home');
})->name('logout');

// Panel Pemilik Warung (Wajib Role Admin)
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
      Route::get('/', fn() => redirect()->route('admin.orders'));
      Route::get('/pesanan', OrderManager::class)->name('orders');
      Route::get('/produk', ProductManager::class)->name('products');
      Route::get('/pembayaran', PaymentSettings::class)->name('payments');
      Route::get('/pengaturan', StoreSettings::class)->name('settings');
});