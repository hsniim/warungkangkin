<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('store_settings', function (Blueprint $table) {
            $table->id();
            $table->string('store_name', 100)->default('Warung Kangkin');
            $table->boolean('is_open')->default(true); // saklar buka / tutup sementara
            $table->string('open_time', 5)->default('05:00');
            $table->string('close_time', 5)->default('21:00');
            $table->unsignedSmallInteger('prep_minutes')->default(30);
            $table->string('whatsapp_number', 20)->default('6281234567890');
            $table->text('address')->nullable();
            $table->string('maps_url')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_settings');
    }
};
