<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('rating_avg', 3, 2)->default(0)->after('sold_count');
            $table->unsignedInteger('reviews_count')->default(0)->after('rating_avg');
        });

        // Sinkronkan skor rating untuk ulasan yang sudah ada sebelumnya
        $stats = DB::table('reviews')
            ->select('product_id', DB::raw('ROUND(AVG(rating), 2) as avg_rating'), DB::raw('COUNT(*) as total_reviews'))
            ->groupBy('product_id')
            ->get();

        foreach ($stats as $row) {
            DB::table('products')
                ->where('id', $row->product_id)
                ->update([
                    'rating_avg' => $row->avg_rating,
                    'reviews_count' => $row->total_reviews,
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['rating_avg', 'reviews_count']);
        });
    }
};