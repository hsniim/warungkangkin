<?php

namespace App\Support;

class PhoneNormalizer
{
      public static function digitsOnly(string $phone): string
      {
            return preg_replace('/\D+/', '', $phone) ?? '';
      }

      /**
       * Ubah nomor ke format lokal Indonesia: 081234567890
       */
      public static function toLocal(string $phone): string
      {
            $digits = self::digitsOnly($phone);

            if ($digits === '') {
                  return '';
            }

            if (str_starts_with($digits, '62')) {
                  return '0' . substr($digits, 2);
            }

            if (str_starts_with($digits, '8')) {
                  return '0' . $digits;
            }

            return $digits;
      }

      /**
       * Ubah nomor ke format internasional tanpa '+': 6281234567890
       */
      public static function toInternational(string $phone): string
      {
            $digits = self::digitsOnly($phone);

            if ($digits === '') {
                  return '';
            }

            if (str_starts_with($digits, '0')) {
                  return '62' . substr($digits, 1);
            }

            if (str_starts_with($digits, '8')) {
                  return '62' . $digits;
            }

            return $digits;
      }

      /**
       * Kembalikan seluruh variasi format untuk pencarian konsisten di database.
       *
       * @return array<int, string>
       */
      public static function variants(string $phone): array
      {
            $local = self::toLocal($phone);
            $intl = self::toInternational($phone);

            if ($local === '' || $intl === '') {
                  return [];
            }

            return array_values(array_unique([$local, $intl, '+' . $intl]));
      }

      public static function isValidIndonesianMobile(string $phone): bool
      {
            $local = self::toLocal($phone);

            return (bool) preg_match('/^08[1-9][0-9]{7,11}$/', $local);
      }

      public static function mask(string $phone): string
      {
            $local = self::toLocal($phone);

            if (strlen($local) < 8) {
                  return $local;
            }

            return substr($local, 0, 4) . '****' . substr($local, -3);
      }
}