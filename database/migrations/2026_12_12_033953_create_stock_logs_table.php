<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30); // initial, restock, order, cancel_restore, adjustment
            $table->integer('qty_change'); // positif (+) masuk, negatif (-) keluar
            $table->unsignedInteger('stock_after');
            $table->string('reference', 60)->nullable(); // misal: WK-261211-XXXX
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['product_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_logs');
    }
};