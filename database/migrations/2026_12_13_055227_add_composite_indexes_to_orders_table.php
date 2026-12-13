<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['order_status', 'updated_at'], 'orders_status_updated_idx');
            $table->index(['customer_phone', 'created_at'], 'orders_phone_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_status_updated_idx');
            $table->dropIndex('orders_phone_created_idx');
        });
    }
};