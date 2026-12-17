<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\PaymentAccount;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    /**
     * DATA CONTOH UNTUK PENGEMBANGAN LOKAL SAJA (kredensial di sini publik di repo).
     * Menolak berjalan di produksi.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('DemoSeeder tidak boleh dijalankan di produksi (berisi kredensial dan rekening contoh).');
        }

        // 1. Akun Admin & Contoh Pelanggan (hanya lokal)
        User::create([
            'name' => 'Admin Warung Kangkin',
            'phone' => '081234567890',
            'email' => 'admin@warungkangkin.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        User::create([
            'name' => 'Budi Santoso',
            'phone' => '089876543210',
            'email' => null,
            'password' => Hash::make('password'),
            'role' => 'customer',
        ]);

        // 2. Metode Pembayaran Transfer & QRIS
        PaymentAccount::insert([
            [
                'type' => 'transfer',
                'provider_name' => 'BCA',
                'account_number' => '1234567890',
                'account_holder' => 'Warung Kangkin',
                'qr_image_path' => null,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'type' => 'qris',
                'provider_name' => 'QRIS Warung Kangkin',
                'account_number' => null,
                'account_holder' => 'Warung Kangkin',
                'qr_image_path' => null, // Nanti di-upload via dashboard admin
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // 3. Kategori Sembako
        $sembako = Category::create(['name' => 'Sembako Pokok', 'slug' => 'sembako-pokok', 'icon' => '🌾', 'sort_order' => 1]);
        $mie = Category::create(['name' => 'Mie & Makanan Instan', 'slug' => 'mie-instan', 'icon' => '🍜', 'sort_order' => 2]);
        $minuman = Category::create(['name' => 'Kopi, Teh & Minuman', 'slug' => 'minuman', 'icon' => '☕', 'sort_order' => 3]);
        $kebersihan = Category::create(['name' => 'Sabun & Kebersihan', 'slug' => 'sabun-kebersihan', 'icon' => '🧼', 'sort_order' => 4]);

        // 4. Produk Multi-Satuan
        $beras = Product::create([
            'category_id' => $sembako->id,
            'name' => 'Beras Ramos Setra Pulen',
            'slug' => 'beras-ramos-setra-pulen',
            'description' => 'Beras pulen bersih kualitas harian.',
            'base_unit' => 'gram',
            'stock_qty' => 50000, // 50 kg
            'min_stock_alert' => 5000,
        ]);
        $beras->units()->createMany([
            ['unit_name' => '1 Kg', 'conversion_qty' => 1000, 'price' => 14500, 'is_default' => true],
            ['unit_name' => '5 Kg', 'conversion_qty' => 5000, 'price' => 70000, 'is_default' => false],
            ['unit_name' => '1 Karung (25 Kg)', 'conversion_qty' => 25000, 'price' => 340000, 'is_default' => false],
        ]);

        $telur = Product::create([
            'category_id' => $sembako->id,
            'name' => 'Telur Ayam Negeri Segar',
            'slug' => 'telur-ayam-negeri-segar',
            'description' => 'Telur ayam negeri pilihan kondisi segar.',
            'base_unit' => 'gram',
            'stock_qty' => 15000, // 15 kg
            'min_stock_alert' => 2000,
        ]);
        $telur->units()->createMany([
            ['unit_name' => '250 Gram (1/4 Kg)', 'conversion_qty' => 250, 'price' => 7500, 'is_default' => false],
            ['unit_name' => '500 Gram (1/2 Kg)', 'conversion_qty' => 500, 'price' => 14500, 'is_default' => false],
            ['unit_name' => '1 Kg', 'conversion_qty' => 1000, 'price' => 28000, 'is_default' => true],
        ]);

        $minyak = Product::create([
            'category_id' => $sembako->id,
            'name' => 'Minyak Goreng Kita Pouch',
            'slug' => 'minyak-goreng-kita-pouch',
            'description' => 'Minyak goreng kemasan pouch 1 liter.',
            'base_unit' => 'pouch',
            'stock_qty' => 36,
            'min_stock_alert' => 6,
        ]);
        $minyak->units()->createMany([
            ['unit_name' => '1 Pouch (1 Liter)', 'conversion_qty' => 1, 'price' => 17000, 'is_default' => true],
            ['unit_name' => '1 Dus (12 Pouch)', 'conversion_qty' => 12, 'price' => 198000, 'is_default' => false],
        ]);

        $indomie = Product::create([
            'category_id' => $mie->id,
            'name' => 'Indomie Mi Goreng Original 85g',
            'slug' => 'indomie-mi-goreng-original',
            'description' => 'Mie instan goreng favorit semua keluarga.',
            'base_unit' => 'bungkus',
            'stock_qty' => 120,
            'min_stock_alert' => 20,
        ]);
        $indomie->units()->createMany([
            ['unit_name' => '1 Bungkus', 'conversion_qty' => 1, 'price' => 3500, 'is_default' => true],
            ['unit_name' => '5 Bungkus', 'conversion_qty' => 5, 'price' => 16500, 'is_default' => false],
            ['unit_name' => '1 Dus (40 Bungkus)', 'conversion_qty' => 40, 'price' => 126000, 'is_default' => false],
        ]);

        $kopi = Product::create([
            'category_id' => $minuman->id,
            'name' => 'Kopi Kapal Api Special Mix 24g',
            'slug' => 'kopi-kapal-api-special-mix',
            'description' => 'Kopi bubuk hitam dengan gula siap seduh.',
            'base_unit' => 'saset',
            'stock_qty' => 80,
            'min_stock_alert' => 10,
        ]);
        $kopi->units()->createMany([
            ['unit_name' => '1 Saset', 'conversion_qty' => 1, 'price' => 2000, 'is_default' => false],
            ['unit_name' => '1 Renceng (10 Saset)', 'conversion_qty' => 10, 'price' => 17500, 'is_default' => true],
        ]);

        $sabun = Product::create([
            'category_id' => $kebersihan->id,
            'name' => 'Sabun Cair Lifebuoy Total 10 Refill 400ml',
            'slug' => 'sabun-cair-lifebuoy-400ml',
            'description' => 'Sabun mandi cair kemasan isi ulang 400ml.',
            'base_unit' => 'pouch',
            'stock_qty' => 18,
            'min_stock_alert' => 4,
        ]);
        $sabun->units()->createMany([
            ['unit_name' => '1 Pouch (400ml)', 'conversion_qty' => 1, 'price' => 21000, 'is_default' => true],
        ]);
    }
}