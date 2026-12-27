<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
      /**
       * Foto utama tetap di `image_path` (dipakai katalog dan kartu produk).
       * Foto ke-2 dan ke-3 disimpan sebagai daftar jalur di `extra_images`.
       */
      public function up(): void
      {
            Schema::table('products', function (Blueprint $table) {
                  $table->json('extra_images')->nullable()->after('image_path');
            });
      }

      public function down(): void
      {
            Schema::table('products', function (Blueprint $table) {
                  $table->dropColumn('extra_images');
            });
      }
};