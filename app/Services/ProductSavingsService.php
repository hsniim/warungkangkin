<?php

namespace App\Services;

use App\Models\ProductUnit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Menghitung "lebih hemat beli banyak" dari data satuan nyata (product_units).
 * Satuan terkecil (conversion_qty paling kecil) dianggap harga eceran; satuan lebih besar
 * disebut hemat hanya bila harga per satuan dasarnya benar-benar lebih murah.
 */
class ProductSavingsService
{
      private const CACHE_KEY = 'hemat_product_ids';
      private const CACHE_TTL = 300;

      /**
       * Penghematan terbaik dari satu produk, atau null bila tidak ada selisih positif.
       *
       * @param  Collection<int, ProductUnit|object>  $units  berisi unit_name, conversion_qty, price
       * @return array{unit: object, retail: object, saving: ?int, percent: int, multiple: ?int}|null
       */
      public function bestFor(Collection $units): ?array
      {
            if ($units->count() < 2) {
                  return null;
            }

            $retail = $units->sortBy([['conversion_qty', 'asc'], ['price', 'asc']])->first();
            $retailQty = (int) $retail->conversion_qty;
            $retailPrice = (int) round((float) $retail->price);

            if ($retailQty <= 0 || $retailPrice <= 0) {
                  return null;
            }

            $best = null;

            foreach ($units as $unit) {
                  $qty = (int) $unit->conversion_qty;
                  $price = (int) round((float) $unit->price);

                  if ($qty <= $retailQty || $price <= 0) {
                        continue;
                  }

                  // Harga per satuan dasar lebih murah <=> price/qty < retailPrice/retailQty (perkalian silang, tanpa pecahan)
                  if ($price * $retailQty >= $retailPrice * $qty) {
                        continue;
                  }

                  // Selisih dalam persen memakai bilangan bulat agar tidak terkena pembulatan desimal (mis. 9,999 menjadi 9)
                  $percent = intdiv(100 * (($retailPrice * $qty) - ($price * $retailQty)), $retailPrice * $qty);
                  $multiple = ($qty % $retailQty === 0) ? intdiv($qty, $retailQty) : null;
                  $saving = $multiple !== null ? ($retailPrice * $multiple) - $price : null;

                  if ($saving !== null && $saving <= 0) {
                        continue;
                  }

                  if ($best === null || $percent > $best['percent']) {
                        $best = [
                              'unit' => $unit,
                              'retail' => $retail,
                              'saving' => $saving,
                              'percent' => max($percent, 1),
                              'multiple' => $multiple,
                        ];
                  }
            }

            return $best;
      }

      /**
       * ID produk aktif yang punya penghematan. Di-cache singkat; hanya ID, jadi harga dan stok kartu tetap segar.
       *
       * @return array<int, int>
       */
      public function productIds(): array
      {
            return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () {
                  return ProductUnit::query()
                        ->join('products', 'products.id', '=', 'product_units.product_id')
                        ->where('products.is_active', true)
                        ->get(['product_units.product_id', 'product_units.unit_name', 'product_units.conversion_qty', 'product_units.price'])
                        ->groupBy('product_id')
                        ->filter(fn(Collection $units) => $this->bestFor($units) !== null)
                        ->keys()
                        ->map(fn($id) => (int) $id)
                        ->values()
                        ->all();
            });
      }
}