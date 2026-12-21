<?php

return [
      // Cadangan lanjutan (dipakai `php artisan warung:backup`)
      'backup' => [
            // Folder salinan kedua (mis. flashdisk / HDD eksternal yang di-mount). Kosong = tidak menyalin.
            'copy_to' => env('BACKUP_COPY_TO', ''),
            // Kata sandi enkripsi AES-256 untuk berkas cadangan. Kosong = tidak dienkripsi. SIMPAN DI TEMPAT AMAN: tanpa ini cadangan tidak bisa dibuka.
            'passphrase' => env('BACKUP_PASSPHRASE', ''),
      ],

      // Batas aman pencarian pesanan tanpa login / pendaftaran
      'register_max_attempts_per_hour' => (int) env('REGISTER_MAX_PER_HOUR', 10),

      // Pesanan COD yang tidak diambil: jumlah strike dalam jendela hari sebelum COD dinonaktifkan untuk nomor itu
      'noshow_strike_limit' => (int) env('NOSHOW_STRIKE_LIMIT', 2),
      'noshow_window_days' => (int) env('NOSHOW_WINDOW_DAYS', 60),

      // Akun admin pertama (dibaca AdminSeeder; hapus ADMIN_PASSWORD dari .env setelah seeding)
      'admin' => [
            'name' => env('ADMIN_NAME', 'Admin Warung Kangkin'),
            'phone' => env('ADMIN_PHONE', ''),
            'email' => env('ADMIN_EMAIL', ''),
            'password' => env('ADMIN_PASSWORD', ''),
      ],
];