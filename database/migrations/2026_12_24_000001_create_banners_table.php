<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
      public function up(): void
      {
            Schema::create('banners', function (Blueprint $table) {
                  $table->id();
                  $table->string('image_path');
                  $table->string('alt', 120);
                  $table->string('href', 255)->nullable();
                  $table->date('starts_on')->nullable();
                  $table->date('ends_on')->nullable();
                  $table->unsignedSmallInteger('sort_order')->default(0);
                  $table->boolean('is_active')->default(true);
                  $table->timestamps();

                  $table->index(['is_active', 'sort_order']);
            });
      }

      public function down(): void
      {
            Schema::dropIfExists('banners');
      }
};