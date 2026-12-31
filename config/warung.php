<?php

return [
      // Cadangan lanjutan (dipakai `php artisan warung:backup`)
      'backup' => [
            // Folder salinan kedua (mis. flashdisk / HDD eksternal yang di-mount). Kosong = tidak menyalin.
            'copy_to' => env('BACKUP_COPY_TO', ''),
            // Kata sandi enkripsi AES-256 untuk berkas cadangan. Kosong = tidak dienkripsi. SIMPAN DI TEMPAT AMAN: tanpa ini cadangan tidak bisa dibuka.
            'passphrase' => env('BACKUP_PASSPHRASE', ''),
      ],

      // Aktifkan (true) bila situs diakses lewat Cloudflare Tunnel agar batas per IP memakai IP asli pengunjung
      'cloudflare_tunnel' => (bool) env('CLOUDFLARE_TUNNEL', false),

      // Batas percobaan login gagal per IP (di luar batas per akun), mencegah penebakan banyak akun dari satu alamat
      'login_max_failures_per_ip' => (int) env('LOGIN_MAX_FAILURES_PER_IP', 20),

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

      // Chip "Pencarian Populer" di kolom cari halaman Produk (kosongkan untuk menyembunyikan)
      'popular_searches' => ['telur', 'minyak', 'beras', 'mie', 'kopi', 'air mineral', 'gula'],

      // Banner bergulir di Beranda: kelola dari panel admin (menu Banner). Daftar di bawah hanya cadangan
      // yang dipakai bila tabel banner di database kosong. Taruh gambar di public/banners (lihat README di folder itu), lalu daftarkan:
      //   ['image' => 'banners/promo-1.webp', 'alt' => 'Diskon beras', 'href' => '/produk?hemat=1', 'starts' => '2026-12-24', 'ends' => '2027-01-02']
      // href (opsional): jalur internal diawali "/" atau alamat https. starts/ends (opsional): tanggal tayang. Maksimal 6.
      'banners' => [],
];