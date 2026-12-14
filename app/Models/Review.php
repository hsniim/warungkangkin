<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
      protected $fillable = [
            'product_id',
            'order_id',
            'user_id',
            'customer_name',
            'rating',
            'comment',
            'image_path',
            'moderation_status',
            'moderation_note',
            'is_verified_purchase',
      ];

      protected function casts(): array
      {
            return [
                  'is_verified_purchase' => 'boolean',
            ];
      }

      public function getReviewerNameAttribute(): string
      {
            return (string) ($this->attributes['customer_name'] ?? 'Pembeli');
      }

      public function setReviewerNameAttribute(?string $value): void
      {
            $this->attributes['customer_name'] = $value;
      }

      public function product(): BelongsTo
      {
            return $this->belongsTo(Product::class);
      }

      public function order(): BelongsTo
      {
            return $this->belongsTo(Order::class);
      }

      public function user(): BelongsTo
      {
            return $this->belongsTo(User::class);
      }

      public function scopeApproved(Builder $query): Builder
      {
            return $query->where('moderation_status', 'approved');
      }
}