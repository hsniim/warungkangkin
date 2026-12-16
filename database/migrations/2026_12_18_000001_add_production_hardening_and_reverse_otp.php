<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
      public function up(): void
      {
            if (Schema::hasTable('users')) {
                  Schema::table('users', function (Blueprint $table) {
                        if (! Schema::hasColumn('users', 'phone_verified_at')) {
                              $table->timestamp('phone_verified_at')->nullable()->after('phone');
                        }
                        if (! Schema::hasColumn('users', 'no_show_count')) {
                              $table->unsignedInteger('no_show_count')->default(0)->after('role');
                        }
                  });
            }

            if (Schema::hasTable('orders')) {
                  Schema::table('orders', function (Blueprint $table) {
                        if (! Schema::hasColumn('orders', 'payment_proof_disk')) {
                              $table->string('payment_proof_disk', 20)->default('local')->after('payment_proof_path');
                        }
                        if (! Schema::hasColumn('orders', 'overdue_notified_at')) {
                              $table->timestamp('overdue_notified_at')->nullable()->after('expires_at');
                        }
                        if (! Schema::hasColumn('orders', 'cancellation_reason')) {
                              $table->string('cancellation_reason', 100)->nullable()->after('order_status');
                        }
                  });

                  // Isi completed_at untuk pesanan lama yang sudah selesai agar filter indeks laporan optimal
                  if (Schema::hasColumn('orders', 'completed_at')) {
                        DB::table('orders')
                              ->where('order_status', 'completed')
                              ->whereNull('completed_at')
                              ->update(['completed_at' => DB::raw('updated_at')]);
                  }
            }

            if (! Schema::hasTable('phone_verifications')) {
                  Schema::create('phone_verifications', function (Blueprint $table) {
                        $table->ulid('id')->primary();
                        $table->string('code', 10)->unique();
                        $table->string('phone', 20)->nullable()->index();
                        $table->string('purpose', 20)->default('checkout'); // checkout | register | account
                        $table->json('payload_snapshot')->nullable();
                        $table->string('status', 20)->default('pending')->index(); // pending | verified | consumed | expired
                        $table->string('consumer_fingerprint', 64)->nullable();
                        $table->timestamp('verified_at')->nullable();
                        $table->timestamp('consumed_at')->nullable();
                        $table->timestamp('expires_at')->index();
                        $table->timestamps();
                  });
            }

            if (! Schema::hasTable('admin_audit_logs')) {
                  Schema::create('admin_audit_logs', function (Blueprint $table) {
                        $table->id();
                        $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                        $table->string('action', 60)->index();
                        $table->string('auditable_type', 100);
                        $table->string('auditable_id', 64);
                        $table->json('old_values')->nullable();
                        $table->json('new_values')->nullable();
                        $table->string('ip_address', 45)->nullable();
                        $table->string('user_agent', 255)->nullable();
                        $table->timestamp('created_at')->useCurrent()->index();

                        $table->index(['auditable_type', 'auditable_id']);
                  });
            }
      }

      public function down(): void
      {
            Schema::dropIfExists('admin_audit_logs');
            Schema::dropIfExists('phone_verifications');

            if (Schema::hasTable('orders')) {
                  Schema::table('orders', function (Blueprint $table) {
                        $cols = array_filter(
                              ['payment_proof_disk', 'overdue_notified_at', 'cancellation_reason'],
                              fn(string $col) => Schema::hasColumn('orders', $col)
                        );
                        if (! empty($cols)) {
                              $table->dropColumn($cols);
                        }
                  });
            }

            if (Schema::hasTable('users')) {
                  Schema::table('users', function (Blueprint $table) {
                        $cols = array_filter(
                              ['phone_verified_at', 'no_show_count'],
                              fn(string $col) => Schema::hasColumn('users', $col)
                        );
                        if (! empty($cols)) {
                              $table->dropColumn($cols);
                        }
                  });
            }
      }
};