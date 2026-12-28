<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
      /**
       * Foto kini milik tiap satuan/varian jual (maksimal 3 per satuan) di `product_units.images`.
       * Foto produk lama (foto utama + `extra_images`) dipindahkan ke satuan utamanya agar tidak ada yang hilang.
       * `products.image_path` tetap dipakai sebagai foto sampul katalog dan kini diisi otomatis dari foto satuan utama.
       */
      public function up(): void
      {
            Schema::table('product_units', function (Blueprint $table) {
                  $table->json('images')->nullable()->after('is_default');
            });

            DB::table('products')
                  ->where(function ($query) {
                        $query->whereNotNull('image_path')->orWhereNotNull('extra_images');
                  })
                  ->orderBy('id')
                  ->chunkById(200, function ($products) {
                        foreach ($products as $product) {
                              $extra = json_decode((string) $product->extra_images, true);
                              $paths = collect([$product->image_path, ...(is_array($extra) ? $extra : [])])
                                    ->filter(fn($path) => is_string($path) && $path !== '')
                                    ->unique()
                                    ->take(3)
                                    ->values()
                                    ->all();

                              if (! $paths) {
                                    continue;
                              }

                              $unit = DB::table('product_units')
                                    ->where('product_id', $product->id)
                                    ->orderByDesc('is_default')
                                    ->orderBy('id')
                                    ->first();

                              if ($unit) {
                                    DB::table('product_units')->where('id', $unit->id)->update(['images' => json_encode($paths)]);
                              }
                        }
                  });

            Schema::table('products', function (Blueprint $table) {
                  $table->dropColumn('extra_images');
            });
      }

      public function down(): void
      {
            Schema::table('products', function (Blueprint $table) {
                  $table->json('extra_images')->nullable()->after('image_path');
            });

            DB::table('product_units')
                  ->whereNotNull('images')
                  ->orderBy('id')
                  ->chunkById(200, function ($units) {
                        foreach ($units as $unit) {
                              $paths = json_decode((string) $unit->images, true);
                              if (! is_array($paths) || count($paths) < 2) {
                                    continue;
                              }

                              DB::table('products')
                                    ->where('id', $unit->product_id)
                                    ->whereNull('extra_images')
                                    ->update(['extra_images' => json_encode(array_slice($paths, 1, 2))]);
                        }
                  });

            Schema::table('product_units', function (Blueprint $table) {
                  $table->dropColumn('images');
            });
      }
};