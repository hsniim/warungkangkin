<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            if (! Schema::hasColumn('reviews', 'order_id')) {
                $table->foreignId('order_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
            }
            if (! Schema::hasColumn('reviews', 'image_path')) {
                $table->string('image_path')->nullable()->after('comment');
            }
            if (! Schema::hasColumn('reviews', 'moderation_status')) {
                $table->string('moderation_status', 20)->default('approved')->after('image_path'); // approved, flagged, hidden
            }
            if (! Schema::hasColumn('reviews', 'moderation_note')) {
                $table->string('moderation_note', 255)->nullable()->after('moderation_status');
            }
            if (! Schema::hasColumn('reviews', 'is_verified_purchase')) {
                $table->boolean('is_verified_purchase')->default(true)->after('moderation_note');
            }

            $table->index(['product_id', 'moderation_status', 'created_at'], 'reviews_prod_mod_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropIndex('reviews_prod_mod_created_idx');
            if (Schema::hasColumn('reviews', 'order_id')) {
                $table->dropConstrainedForeignId('order_id');
            }
            $table->dropColumn(array_filter([
                Schema::hasColumn('reviews', 'image_path') ? 'image_path' : null,
                Schema::hasColumn('reviews', 'moderation_status') ? 'moderation_status' : null,
                Schema::hasColumn('reviews', 'moderation_note') ? 'moderation_note' : null,
                Schema::hasColumn('reviews', 'is_verified_purchase') ? 'is_verified_purchase' : null,
            ]));
        });
    }
};