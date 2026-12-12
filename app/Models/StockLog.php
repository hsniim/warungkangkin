<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockLog extends Model
{
      protected $fillable = [
            'product_id',
            'type',
            'qty_change',
            'stock_after',
            'reference',
            'notes',
      ];

      public function product(): BelongsTo
      {
            return $this->belongsTo(Product::class);
      }

      public function getTypeLabelAttribute(): string
      {
            return match ($this->type) {
                  'initial' => 'Stok Awal',
                  'restock' => 'Restok Masuk',
                  'order' => 'Pesanan Pembeli',
                  'cancel_restore' => 'Batal Pesanan',
                  'adjustment' => 'Koreksi Opname',
                  default => $this->type,
            };
      }
}