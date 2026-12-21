# Panduan Deploy Warung Kangkin

## 1. Server
- PHP 8.3 (ext: mbstring, gd, curl, redis, pdo_mysql, openssl), MariaDB, Redis, Nginx, Node 20+ (hanya untuk build), Supervisor.
- Buat database dan pengguna MariaDB khusus (jangan root).

## 2. Pertama kali
```sh
git clone https://github.com/hsniim/warungkangkin.git /var/www/warungkangkin && cd /var/www/warungkangkin
composer install --no-dev --optimize-autoloader
cp .env.production.example .env      # lalu isi semua nilai GANTI (termasuk ADMIN_PHONE dan ADMIN_PASSWORD)
php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --force          # produksi: HANYA membuat admin dari ADMIN_PHONE/ADMIN_PASSWORD (tanpa data contoh)
php artisan warung:move-proofs       # pindahkan bukti bayar lama ke penyimpanan privat
php artisan storage:link
npm ci && npm run build
php artisan optimize                 # config, route, view, event cache
sudo chown -R www-data:www-data storage bootstrap/cache
```

Setelah seeding, **hapus `ADMIN_PASSWORD` dari `.env`** lalu jalankan `php artisan config:clear && php artisan optimize`.
Seeder aman diulang (tidak menimpa akun yang sudah ada). Data contoh (`DemoSeeder`) hanya untuk lokal dan menolak berjalan di produksi.
Bila server pernah di-seed dengan versi lama, hapus akun contoh: `php artisan tinker --execute="App\\Models\\User::whereIn('phone',['081234567890','089876543210'])->delete(); App\\Models\\PaymentAccount::where('account_number','1234567890')->delete();"`
(pastikan admin baru Anda sudah dibuat dan bisa login sebelum menghapus.) Lalu isi rekening/QRIS asli lewat panel admin.

## 3. Proses latar (wajib)
- Cron: `* * * * * cd /var/www/warungkangkin && php artisan schedule:run >> /dev/null 2>&1`
  (menjalankan: batal otomatis QRIS/transfer, COD terlambat, kesehatan WA, pembersihan, anonimisasi, backup 02:30)
- Antrean: pakai `deploy/supervisor-queue.conf.example`.
- Nginx: pakai `deploy/nginx.conf.example`, pasang HTTPS.

## 4. WhatsApp
- Cloud API: Callback URL `https://DOMAIN/webhooks/whatsapp`, Verify Token = `WA_CLOUD_VERIFY_TOKEN`, isi `WA_CLOUD_APP_SECRET`.
- WAHA: arahkan webhook ke URL yang sama dengan header `X-Webhook-Secret` = `WA_WAHA_WEBHOOK_SECRET`.
- Tanpa secret, webhook DITOLAK (sengaja, demi keamanan).

## 5. Setelah pembaruan kode
```sh
git pull && composer install --no-dev --optimize-autoloader && php artisan migrate --force
npm ci && npm run build && php artisan optimize && php artisan queue:restart
```

## 6. Cadangan
- Backup harian otomatis ke `storage/app/private/backups` (database, foto publik, bukti bayar privat), dienkripsi bila `BACKUP_PASSPHRASE` diisi, dan disalin ke `BACKUP_COPY_TO` bila diisi.
- UJI PEMULIHAN setidaknya sekali: ekstrak/dekripsi (`openssl enc -d -aes-256-cbc -pbkdf2 -in berkas.enc -out berkas -pass env:PASS`), impor ke database uji.

## 7. Daftar periksa sebelum buka
- [ ] APP_DEBUG=false, APP_ENV=production, SESSION_SECURE_COOKIE=true, HTTPS aktif
- [ ] Password admin awal diganti, APP_KEY dan password DB unik
- [ ] `schedule:run` dan queue worker berjalan (`supervisorctl status`)
- [ ] Webhook WA diuji dengan nomor nyata; verifikasi tampil di admin
- [ ] Satu pesanan uji penuh: pesan → bayar/COD → siap → selesai; stok sesuai
- [ ] Uji pemulihan backup
