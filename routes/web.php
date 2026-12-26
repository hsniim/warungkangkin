<?php

use App\Livewire\Admin\CustomerManager;
use App\Livewire\Admin\OrderManager;
use App\Livewire\Admin\PaymentSettings;
use App\Livewire\Admin\ProductManager;
use App\Livewire\Admin\ReviewManager;
use App\Livewire\Admin\SalesReport;
use App\Livewire\Admin\StoreSettings;
use App\Livewire\Auth\CustomerLogin;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Catalog;
use App\Livewire\Checkout;
use App\Livewire\CustomerAccount;
use App\Livewire\CustomerProfile;
use App\Livewire\Notifications;
use App\Livewire\OrderDetail;
use App\Livewire\OrderHistory;
use App\Livewire\ProductDetail;
use App\Livewire\Storefront;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaymentProofController;
use App\Http\Controllers\WhatsAppResumeController;
use App\Http\Controllers\WhatsAppWebhookController;

Route::get('/pesanan/{order:order_code}/bukti-bayar', [PaymentProofController::class, 'show'])
      ->name('orders.payment-proof');

Route::get('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify'])
      ->name('webhooks.whatsapp.verify');
Route::post('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'handle'])
      ->middleware('throttle:60,1')
      ->name('webhooks.whatsapp.handle');

Route::get('/verifikasi-wa/lanjut/{ticket}', WhatsAppResumeController::class)
      ->middleware(['signed', 'throttle:20,1'])
      ->name('wa.verify.resume');

// Halaman Pelanggan
Route::get('/', Storefront::class)->name('home');
Route::get('/produk', Catalog::class)->name('products.index');
Route::redirect('/katalog', '/produk');
Route::get('/produk/{product:slug}', ProductDetail::class)->name('products.show');
Route::get('/checkout', Checkout::class)->name('checkout');
Route::get('/pesanan', OrderHistory::class)->name('orders.index');
Route::get('/pesanan/{order:order_code}', OrderDetail::class)->name('orders.show');

// Autentikasi Pembeli (Opsional)
Route::get('/masuk', CustomerLogin::class)->name('customer.login');
Route::get('/daftar', Register::class)->name('customer.register');
// Akun terbuka untuk tamu juga: tamu melihat pesanan aktif di perangkat ini dan ajakan masuk/daftar
Route::get('/akun', CustomerAccount::class)->name('customer.account');
Route::get('/akun/profil', CustomerProfile::class)->name('customer.profile');
// Jumlah pesanan aktif untuk pembaruan badge otomatis (ringan, tidak di-cache)
Route::get('/notifikasi', Notifications::class)->name('notifications.index');
Route::get('/akun/badge', fn() => response()
      ->json([
            'total' => app(\App\Services\ActiveOrderService::class)->count(),
            'notifications' => app(\App\Services\NotificationService::class)->unreadCount(),
      ])
      ->header('Cache-Control', 'no-store, private'))->middleware('throttle:30,1')->name('customer.badge');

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
      Route::get('/pelanggan', CustomerManager::class)->name('customers');
      Route::get('/ulasan', ReviewManager::class)->name('reviews');
      Route::get('/laporan', SalesReport::class)->name('reports');
      Route::get('/pembayaran', PaymentSettings::class)->name('payments');
      Route::get('/pengaturan-pembayaran', PaymentSettings::class)->name('payment-settings');
      Route::get('/banner', \App\Livewire\Admin\BannerManager::class)->name('banners');
      Route::get('/pengaturan', StoreSettings::class)->name('settings');
});