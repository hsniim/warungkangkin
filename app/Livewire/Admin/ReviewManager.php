<?php

namespace App\Livewire\Admin;

use App\Models\Review;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class ReviewManager extends Component
{
      use WithPagination;

      public string $statusFilter = 'all'; // all, flagged, approved, hidden
      public string $search = '';
      public ?string $lightboxUrl = null;

      // Modal Konfirmasi Aksi Moderasi
      public bool $showConfirmModal = false;
      public ?int $targetReviewId = null;
      public string $targetAction = ''; // approve, hide, delete
      public string $confirmTitle = '';
      public string $confirmMessage = '';

      public function updatedStatusFilter(): void
      {
            $this->resetPage();
      }

      public function updatedSearch(): void
      {
            $this->resetPage();
      }

      public function askAction(int $reviewId, string $action): void
      {
            $review = Review::with('product')->findOrFail($reviewId);

            $this->targetReviewId = $review->id;
            $this->targetAction = $action;

            if ($action === 'approve') {
                  $this->confirmTitle = 'Tayangkan Ulasan Ini?';
                  $this->confirmMessage = "Ulasan dari {$review->reviewer_name} untuk produk {$review->product?->name} akan ditampilkan ke publik.";
            } elseif ($action === 'hide') {
                  $this->confirmTitle = 'Sembunyikan Ulasan Ini?';
                  $this->confirmMessage = "Ulasan dari {$review->reviewer_name} akan disembunyikan dari halaman produk dan tidak dihitung dalam skor rating.";
            } else {
                  $this->confirmTitle = 'Hapus Permanen Ulasan Ini?';
                  $this->confirmMessage = "Ulasan beserta foto lampirannya dari {$review->reviewer_name} akan dihapus permanen.";
            }

            $this->showConfirmModal = true;
      }

      public function executeAction(): void
      {
            $this->showConfirmModal = false;
            if (! $this->targetReviewId) {
                  return;
            }

            $review = Review::with('product')->findOrFail($this->targetReviewId);
            $product = $review->product;

            if ($this->targetAction === 'approve') {
                  $review->update([
                        'moderation_status' => 'approved',
                        'moderation_note' => 'Disetujui admin',
                  ]);
                  $msg = 'Ulasan berhasil ditayangkan.';
            } elseif ($this->targetAction === 'hide') {
                  $review->update([
                        'moderation_status' => 'hidden',
                        'moderation_note' => 'Disembunyikan oleh admin',
                  ]);
                  $msg = 'Ulasan disembunyikan dari publik.';
            } else {
                  if ($review->image_path && Storage::disk('public')->exists($review->image_path)) {
                        Storage::disk('public')->delete($review->image_path);
                  }
                  $review->delete();
                  $msg = 'Ulasan dihapus permanen.';
            }

            $product?->recalculateRating();
            $this->dispatch('toast', message: $msg, type: 'success');
      }

      public function render()
      {
            $reviews = Review::with(['product', 'order'])
                  ->when($this->statusFilter !== 'all', fn($q) => $q->where('moderation_status', $this->statusFilter))
                  ->when(trim($this->search) !== '', function ($q) {
                        $term = '%' . trim($this->search) . '%';
                        $q->where(fn($sub) => $sub->where('reviewer_name', 'like', $term)
                              ->orWhere('comment', 'like', $term)
                              ->orWhereHas('product', fn($p) => $p->where('name', 'like', $term)));
                  })
                  ->latest()
                  ->paginate(15);

            $flaggedCount = Review::where('moderation_status', 'flagged')->count();

            return view('livewire.admin.review-manager', [
                  'reviews' => $reviews,
                  'flaggedCount' => $flaggedCount,
            ]);
      }
}