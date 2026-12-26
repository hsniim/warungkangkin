<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
      public function up(): void
      {
            Schema::table('products', function (Blueprint $table) {
                  // Alias pencarian sehari-hari, mis. "indomi, mie instan, odol". Tanpa indeks: pencarian memakai LIKE %kata%.
                  $table->string('search_keywords', 255)->nullable()->after('description');
            });
      }

      public function down(): void
      {
            Schema::table('products', function (Blueprint $table) {
                  $table->dropColumn('search_keywords');
            });
      }
};