<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Pemberitahuan pesanan milik pengunjung ini. Kepemilikan memakai aturan yang sama dengan badge pesanan
 * (akun login, atau perangkat lewat sesi + cookie), jadi tamu juga menerima pemberitahuan tanpa daftar.
 */
class NotificationService
{
      private const MEMO = 'notification_unread_memo';

      public function __construct(private ActiveOrderService $active) {}

      /** Apakah pengunjung ini punya pesanan sama sekali (bila tidak, tidak perlu cek maupun polling). */
      public function hasRecipient(): bool
      {
            $user = Auth::user();

            return ! $user?->isAdmin() && ($user !== null || $this->active->deviceCodes() !== []);
      }

      public function unreadCount(): int
      {
            $request = request();
            if ($request->attributes->has(self::MEMO)) {
                  return $request->attributes->get(self::MEMO);
            }

            $count = $this->query()?->whereNull('read_at')->count() ?? 0;
            $request->attributes->set(self::MEMO, $count);

            return $count;
      }

      /** @return Collection<int, OrderNotification> terbaru dulu */
      public function recent(int $limit): Collection
      {
            return $this->query()
                  ?->with('order:id,order_code,access_token')
                  ->latest('id')
                  ->limit($limit)
                  ->get() ?? collect();
      }

      public function find(int $id): ?OrderNotification
      {
            return $this->query()?->with('order:id,order_code,access_token')->find($id);
      }

      public function markRead(int $id): void
      {
            $this->query()?->whereKey($id)->whereNull('read_at')->update(['read_at' => now()]);
            request()->attributes->remove(self::MEMO);
      }

      public function markAllRead(): void
      {
            $this->query()?->whereNull('read_at')->update(['read_at' => now()]);
            request()->attributes->remove(self::MEMO);
      }

      /** @return Builder<OrderNotification>|null */
      private function query(): ?Builder
      {
            if (! $this->hasRecipient()) {
                  return null;
            }

            $user = Auth::user();
            $codes = $this->active->deviceCodes();

            $orders = Order::query()
                  ->select('id')
                  ->where(fn($q) => $this->active->ownedBy($q, $user, $codes));

            return OrderNotification::query()->whereIn('order_id', $orders);
      }
}