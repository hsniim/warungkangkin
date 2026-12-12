<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class StoreSetting extends Model
{
      protected $fillable = [
            'store_name',
            'is_open',
            'open_time',
            'close_time',
            'prep_minutes',
            'max_cod_amount',
            'whatsapp_number',
            'address',
            'maps_url',
      ];

      protected function casts(): array
      {
            return [
                  'is_open' => 'boolean',
                  'max_cod_amount' => 'decimal:2',
            ];
      }

      public static function current(): self
      {
            $data = Cache::remember('store_settings_data', 3600, function () {
                  $setting = self::firstOrCreate([], [
                        'store_name' => 'Warung Kangkin',
                        'is_open' => true,
                        'open_time' => '05:00',
                        'close_time' => '21:00',
                        'prep_minutes' => 30,
                        'max_cod_amount' => 300000,
                        'whatsapp_number' => '6281234567890',
                        'address' => 'Lokasi Warung Kangkin (Silakan atur alamat lengkap di Panel Admin)',
                        'maps_url' => 'https://maps.google.com',
                  ]);

                  return $setting->toArray();
            });

            $instance = new self();
            $instance->forceFill($data);
            $instance->exists = true;

            return $instance;
      }

      public static function clearCache(): void
      {
            Cache::forget('store_settings_data');
      }
}