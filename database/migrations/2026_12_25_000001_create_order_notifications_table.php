<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
      public function up(): void
      {
            Schema::create('order_notifications', function (Blueprint $table) {
                  $table->id();
                  $table->foreignId('order_id')->constrained()->cascadeOnDelete();
                  $table->string('type', 30);
                  $table->string('title', 80);
                  $table->string('body', 200);
                  $table->timestamp('read_at')->nullable();
                  $table->timestamp('created_at')->useCurrent();

                  // Satu pemberitahuan per jenis kejadian per pesanan (aman bila perubahan tercatat dua kali)
                  $table->unique(['order_id', 'type']);
                  $table->index(['order_id', 'read_at']);
                  $table->index('created_at');
            });
      }

      public function down(): void
      {
            Schema::dropIfExists('order_notifications');
      }
};