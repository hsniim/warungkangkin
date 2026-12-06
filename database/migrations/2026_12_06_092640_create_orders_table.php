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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 30)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name', 100);
            $table->string('customer_phone', 20);
            $table->string('pickup_time_slot', 60)->nullable(); // misal: "Hari ini, 16:00 - 17:00"
            $table->decimal('total_amount', 12, 2);
            $table->string('payment_method', 20); // transfer, qris, cod
            $table->string('payment_status', 30)->default('unpaid'); // unpaid, waiting_verification, paid, cancelled
            $table->string('payment_proof_path')->nullable();
            $table->string('order_status', 30)->default('pending'); // pending, confirmed, packing, ready_for_pickup, completed, cancelled
            $table->text('notes')->nullable();
            $table->timestamp('expires_at')->nullable(); // batas waktu upload bukti transfer/qris
            $table->timestamps();

            $table->index(['order_status', 'created_at']);
            $table->index('customer_phone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
