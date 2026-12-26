<?php

namespace App\Observers;

use App\Models\Order;
use App\Models\OrderNotification;

/**
 * Membuat pemberitahuan untuk pembeli setiap kali status pesanan berubah, dari mana pun perubahannya
 * (panel admin, pembatalan otomatis, verifikasi pembayaran), sehingga tidak ada jalur yang terlewat.
 */
class OrderObserver
{
      public function updated(Order $order): void
      {
            $code = $order->order_code;
            $note = null;

            if ($order->wasChanged('order_status')) {
                  $note = match ($order->order_status) {
                        'confirmed' => $order->payment_status === 'paid'
                              ? ['payment_paid', 'Pembayaran diterima', "Pesanan {$code} sudah dikonfirmasi dan akan segera dikemas."]
                              : ['order_confirmed', 'Pesanan diterima', "Pesanan {$code} sudah diterima warung."],
                        'packing' => ['order_packing', 'Pesanan sedang dikemas', "Pesanan {$code} sedang disiapkan."],
                        'ready_for_pickup' => ['order_ready', 'Pesanan siap diambil', "Pesanan {$code} sudah siap. Silakan ambil di warung."],
                        'completed' => ['order_completed', 'Pesanan selesai', "Terima kasih sudah berbelanja. Bagikan ulasan untuk pesanan {$code}."],
                        'cancelled' => ['order_cancelled', 'Pesanan dibatalkan', "Pesanan {$code} dibatalkan dan stok sudah dikembalikan."],
                        default => null,
                  };
            } elseif ($order->wasChanged('payment_status') && $order->payment_status === 'paid') {
                  $note = ['payment_paid', 'Pembayaran diterima', "Pembayaran pesanan {$code} sudah diverifikasi."];
            }

            if ($note === null) {
                  return;
            }

            [$type, $title, $body] = $note;

            OrderNotification::firstOrCreate(
                  ['order_id' => $order->id, 'type' => $type],
                  ['title' => $title, 'body' => $body]
            );
      }
}