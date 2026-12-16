<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class PhoneVerification extends Model
{
      use HasUlids;

      protected $fillable = [
            'code',
            'phone',
            'purpose',
            'payload_snapshot',
            'status',
            'consumer_fingerprint',
            'verified_at',
            'consumed_at',
            'expires_at',
      ];

      protected $casts = [
            'payload_snapshot' => 'array',
            'verified_at' => 'datetime',
            'consumed_at' => 'datetime',
            'expires_at' => 'datetime',
      ];

      /**
       * Hasilkan kode 6 karakter tanpa huruf/angka mirip (0/O/1/I/L) agar mudah dibaca pembeli.
       */
      public static function generateSafeCode(): string
      {
            $alphabet = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
            $maxIndex = strlen($alphabet) - 1;

            do {
                  $code = '';
                  for ($i = 0; $i < 6; $i++) {
                        $code .= $alphabet[random_int(0, $maxIndex)];
                  }
            } while (self::where('code', $code)->where('expires_at', '>', now())->exists());

            return $code;
      }

      public function isExpired(): bool
      {
            return $this->expires_at !== null && $this->expires_at->isPast();
      }

      public function isVerified(): bool
      {
            return in_array($this->status, ['verified', 'consumed'], true);
      }
}