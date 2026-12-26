<?php

namespace App\Livewire;

use App\Services\NotificationService;
use App\Support\BackLink;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Pusat notifikasi pembeli: daftar perubahan status pesanan. */
class Notifications extends Component
{
      private const PAGE = 20;

      public int $limit = self::PAGE;

      #[Locked]
      public string $backUrl = '';

      public function mount(): void
      {
            $this->backUrl = BackLink::previous(route('home'));
      }

      public function open(int $id, NotificationService $service)
      {
            $item = $service->find($id);
            if (! $item) {
                  return null;
            }

            $service->markRead($id);

            return $this->redirectRoute('orders.show', ['order' => $item->order->order_code, 'token' => $item->order->access_token], navigate: true);
      }

      public function markAllRead(NotificationService $service): void
      {
            $service->markAllRead();
      }

      public function loadMore(): void
      {
            $this->limit = min($this->limit + self::PAGE, 100);
      }

      public function render(NotificationService $service)
      {
            $items = $service->recent($this->limit + 1);

            return view('livewire.notifications', [
                  'items' => $items->take($this->limit),
                  'hasMore' => $items->count() > $this->limit && $this->limit < 100,
                  'unread' => $service->unreadCount(),
            ]);
      }
}