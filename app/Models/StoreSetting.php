<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreSetting extends Model
{
      protected $fillable = [
            'store_name',
            'is_open',
            'open_time',
            'close_time',
            'prep_minutes',
            'whatsapp_number',
            'address',
            'maps_url',
            'max_cod_amount',
      ];

      protected function casts(): array
      {
            return [
                  'is_open' => 'boolean',
                  'max_cod_amount' => 'decimal:2',
            ];
      }

      public function getIsManuallyClosedAttribute(): bool
      {
            return ! (bool) $this->is_open;
      }

      public function setIsManuallyClosedAttribute(mixed $value): void
      {
            $this->attributes['is_open'] = ! (bool) $value;
      }

      protected static function booted(): void
      {
            // Pengaturan yang baru disimpan harus terbaca segar oleh pemanggil berikutnya
            static::saved(fn() => app()->forgetInstance(self::MEMO));
      }

      private const MEMO = 'current.store_setting';

      /** Satu baris pengaturan toko, dibaca sekali per permintaan (layout, header, dan komponen memakainya bersamaan). */
      public static function current(): self
      {
            $app = app();
            if ($app->bound(self::MEMO)) {
                  return $app->make(self::MEMO);
            }

            $setting = static::loadOrCreate();
            $app->instance(self::MEMO, $setting);

            return $setting;
      }

      private static function loadOrCreate(): self
      {
            return static::firstOrCreate([], [
                  'store_name' => 'Warung Kangkin',
                  'is_open' => true,
                  'open_time' => '05:00',
                  'close_time' => '21:00',
                  'prep_minutes' => 30,
                  'whatsapp_number' => '6281234567890',
            ]);
      }
}