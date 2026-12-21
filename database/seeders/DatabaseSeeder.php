<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            // Produksi: hanya akun admin dari .env. Tanpa pelanggan, rekening, atau produk contoh.
            $this->call(AdminSeeder::class);

            return;
        }

        // Lokal/pengembangan: data contoh lengkap.
        $this->call(DemoSeeder::class);
    }
}