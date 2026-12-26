<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pemberitahuan untuk pembeli, dibuat otomatis saat status pesanan berubah. */
class OrderNotification extends Model
{
      public const UPDATED_AT = null;

      protected $fillable = ['order_id', 'type', 'title', 'body', 'read_at'];

      protected function casts(): array
      {
            return ['read_at' => 'datetime'];
      }

      public function order(): BelongsTo
      {
            return $this->belongsTo(Order::class);
      }
}