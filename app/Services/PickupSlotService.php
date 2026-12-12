<?php

namespace App\Services;

use App\Models\StoreSetting;
use Carbon\Carbon;

class PickupSlotService
{
      public function getAvailableSlots(): array
      {
            $setting = StoreSetting::current();
            $now = Carbon::now('Asia/Jakarta');

            [$openH, $openM] = array_map('intval', explode(':', $setting->open_time));
            [$closeH, $closeM] = array_map('intval', explode(':', $setting->close_time));
            $prepMinutes = (int) $setting->prep_minutes;

            $todayOpen = $now->copy()->setTime($openH, $openM, 0);
            $todayClose = $now->copy()->setTime($closeH, $closeM, 0);
            $lastOrderCutoff = $todayClose->copy()->subMinutes($prepMinutes);

            // Bangun daftar interval 2 jam dari jam buka sampai jam tutup (05:00 - 21:00)
            $intervals = [];
            $cursor = $todayOpen->copy();
            while ($cursor->lt($todayClose)) {
                  $slotEnd = $cursor->copy()->addHours(2);
                  if ($slotEnd->gt($todayClose)) {
                        $slotEnd = $todayClose->copy();
                  }

                  $intervals[] = [
                        'start' => $cursor->copy(),
                        'end' => $slotEnd->copy(),
                        'label' => $cursor->format('H:i') . ' - ' . $slotEnd->format('H:i'),
                  ];

                  $cursor->addHours(2);
            }

            $slots = [];
            $isCurrentlyOpen = false;
            $statusBanner = '';

            // 1. Jika admin menekan saklar "Tutup Sementara"
            if (! $setting->is_open) {
                  $statusBanner = 'Warung sedang tutup sementara hari ini. Pesanan dijadwalkan untuk pengambilan besok.';
                  foreach ($intervals as $interval) {
                        $slots[] = 'Besok, ' . $interval['label'];
                  }

                  return [
                        'is_currently_open' => false,
                        'is_temporarily_closed' => true,
                        'status_banner' => $statusBanner,
                        'slots' => $slots,
                        'default_slot' => $slots[0] ?? 'Besok, 05:00 - 07:00',
                  ];
            }

            // 2. Jika berada di dalam jam operasional aktif (05:00 s/d 20:30)
            if ($now->gte($todayOpen) && $now->lte($lastOrderCutoff)) {
                  $isCurrentlyOpen = true;
                  $slots[] = "Secepatnya (15 - {$prepMinutes} menit lagi)";

                  $earliestReady = $now->copy()->addMinutes($prepMinutes);
                  foreach ($intervals as $interval) {
                        if ($earliestReady->lt($interval['end'])) {
                              $slots[] = 'Hari ini, ' . $interval['label'];
                        }
                  }
            } elseif ($now->lt($todayOpen)) {
                  // 3. Dini hari sebelum jam 05:00 pagi
                  $statusBanner = "Warung buka pukul {$setting->open_time} WIB. Pilih jam pengambilan hari ini:";
                  foreach ($intervals as $interval) {
                        $slots[] = 'Hari ini, ' . $interval['label'];
                  }
            } else {
                  // 4. Malam hari setelah jam 20:30 / tutup
                  $statusBanner = "Warung sudah tutup (buka pukul {$setting->open_time} - {$setting->close_time} WIB). Pesanan disiapkan untuk besok pagi.";
                  foreach ($intervals as $interval) {
                        $slots[] = 'Besok, ' . $interval['label'];
                  }
            }

            return [
                  'is_currently_open' => $isCurrentlyOpen,
                  'is_temporarily_closed' => false,
                  'status_banner' => $statusBanner,
                  'slots' => $slots,
                  'default_slot' => $slots[0] ?? 'Besok, 05:00 - 07:00',
            ];
      }
}