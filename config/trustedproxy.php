<?php

// Daftar proxy tepercaya dibaca di sini (bukan di bootstrap/app.php) agar tetap bekerja setelah `php artisan config:cache`.
// TRUSTED_PROXIES: '*' (semua; hanya bila aplikasi TIDAK bisa diakses langsung), daftar IP dipisah koma
// (mis. 127.0.0.1,10.0.0.5), atau kosong = tidak percaya header proxy sama sekali (aman bila tanpa proxy).
return [
      'proxies' => env('TRUSTED_PROXIES', '127.0.0.1'),
];