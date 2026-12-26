<?php

namespace App\Livewire;

use App\Jobs\ModerateReviewJob;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Services\CartService;
use App\Services\ImageOptimizerService;
use App\Services\ReviewModerationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Support\BackLink;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

class ProductDetail extends Component
{
    use WithFileUploads;

    public Product $product;

    #[Locked]
    public string $backUrl = '';

    public ?int $selectedUnitId = null;
    public int $qty = 1;

    #[Url(except: '')]
    public string $review_order = '';

    public string $verifyOrderCode = '';

    public int $reviewRating = 5;
    public string $reviewComment = '';
    public $reviewPhoto = null;
    public bool $removeExistingReviewPhoto = false;
    public bool $showReviewConfirmModal = false;

    public bool $showAllReviewsModal = false;
    public string $reviewFilter = 'all';
    public ?string $lightboxImageUrl = null;

    public ?int $eligibleOrderId = null;
    public ?string $eligibleOrderCode = null;
    public ?int $editingReviewId = null;
    public ?string $existingReviewPhotoPath = null;

    public function mount(Product $product): void
    {
        if (! $product->is_active) {
            abort(404);
        }

        $this->backUrl = BackLink::previous(route('products.index'));
        $this->product = $product->load(['category', 'units']);

        $defaultUnit = $this->product->units->firstWhere('is_default', true)
            ?? $this->product->units->first();

        $this->selectedUnitId = $defaultUnit?->id;

        if ($this->review_order !== '') {
            $this->verifyOrderCode = strtoupper(trim($this->review_order));
        }

        $this->resolveEligibleOrder();
    }

    public function selectUnit(int $unitId): void
    {
        $this->selectedUnitId = $unitId;
        $this->qty = 1;
    }

    public function incrementQty(): void
    {
        $unit = $this->product->units->firstWhere('id', $this->selectedUnitId);
        if (! $unit || $unit->conversion_qty <= 0) {
            return;
        }

        $maxQty = (int) floor($this->product->stock_qty / $unit->conversion_qty);
        if ($this->qty < $maxQty) {
            $this->qty++;
        }
    }

    public function decrementQty(): void
    {
        if ($this->qty > 1) {
            $this->qty--;
        }
    }

    public function addToCart(CartService $cartService): void
    {
        if (! $this->selectedUnitId) {
            return;
        }

        $result = $cartService->add($this->selectedUnitId, $this->qty);

        if (! $result['success']) {
            $this->dispatch('toast', message: $result['message'], type: 'error');
            return;
        }

        $this->qty = 1;
        $this->dispatch('cart-updated', totalItems: $cartService->getCart()['total_items']);
        $this->dispatch('toast', message: $result['message'], type: 'success');
    }

    public function buyNow(CartService $cartService): void
    {
        if (! $this->selectedUnitId) {
            return;
        }

        $result = $cartService->setExpressItem($this->selectedUnitId, $this->qty);

        if (! $result['success']) {
            $this->dispatch('toast', message: $result['message'], type: 'error');
            return;
        }

        $this->redirectRoute('checkout', ['mode' => 'express'], navigate: true);
    }

    public function checkOrderForReview(): void
    {
        $this->validate([
            'verifyOrderCode' => ['required', 'string', 'min:6', 'max:30'],
        ], [
            'verifyOrderCode.required' => 'Masukkan kode nota pesanan Anda (contoh: WK-261213-XXXX).',
        ]);

        $this->verifyOrderCode = strtoupper(trim($this->verifyOrderCode));
        $this->resolveEligibleOrder();

        if (! $this->eligibleOrderId) {
            $this->addError('verifyOrderCode', 'Kode nota tidak ditemukan, belum berstatus Selesai Diambil, atau tidak memuat produk ini.');
            return;
        }

        $this->resetErrorBag('verifyOrderCode');
        $this->dispatch('toast', message: "Nota {$this->eligibleOrderCode} terverifikasi! Silakan tulis ulasan Anda.", type: 'success');
    }

    public function confirmReviewSubmit(): void
    {
        $this->resolveEligibleOrder();

        if (! $this->eligibleOrderId) {
            $this->dispatch('toast', message: 'Ulasan hanya dapat dikirim setelah pesanan barang ini selesai diambil.', type: 'error');
            return;
        }

        $this->validate([
            'reviewRating' => ['required', 'integer', 'min:1', 'max:5'],
            'reviewComment' => ['nullable', 'string', 'max:500'],
            'reviewPhoto' => ['nullable', 'image', 'max:3072'],
        ], [
            'reviewRating.required' => 'Pilih jumlah bintang penilaian.',
            'reviewComment.max' => 'Komentar maksimal 500 karakter.',
            'reviewPhoto.image' => 'File lampiran harus berupa foto (JPG/PNG).',
            'reviewPhoto.max' => 'Ukuran foto ulasan maksimal 3 MB.',
        ]);

        $this->showReviewConfirmModal = true;
    }

    public function submitReview(
        ImageOptimizerService $imageOptimizer,
        ReviewModerationService $moderationService
    ): void {
        $this->showReviewConfirmModal = false;
        $this->resolveEligibleOrder();

        if (! $this->eligibleOrderId) {
            $this->dispatch('toast', message: 'Nota pesanan tidak valid untuk ulasan ini.', type: 'error');
            return;
        }

        $order = Order::findOrFail($this->eligibleOrderId);
        $existingReview = $this->editingReviewId ? Review::find($this->editingReviewId) : null;

        $storedPhotoPath = $existingReview?->image_path;
        $newlyUploadedPath = null;

        if ($this->removeExistingReviewPhoto) {
            $storedPhotoPath = null;
        }

        if ($this->reviewPhoto) {
            $newlyUploadedPath = $imageOptimizer->storeOptimized($this->reviewPhoto, 'reviews', 1024, 75);
            $storedPhotoPath = $newlyUploadedPath;
        }

        $useAsyncQueue = $storedPhotoPath !== null && config('queue.default') !== 'sync';

        if ($useAsyncQueue) {
            $status = 'flagged';
            $moderationNote = 'Menunggu pemeriksaan otomatis foto ulasan di antrean.';
        } else {
            $moderation = $moderationService->evaluate($this->reviewComment, $storedPhotoPath);

            if ($moderation['action'] === 'reject') {
                if ($newlyUploadedPath) {
                    Storage::disk('public')->delete($newlyUploadedPath);
                }
                $this->dispatch('toast', message: $moderation['message'] ?? 'Ulasan tidak memenuhi ketentuan.', type: 'error');
                return;
            }

            $status = $moderation['action'] === 'flag' ? 'flagged' : 'approved';
            $moderationNote = $moderation['note'] ?? null;
        }

        if ($existingReview && $this->removeExistingReviewPhoto && $existingReview->image_path && $existingReview->image_path !== $storedPhotoPath) {
            Storage::disk('public')->delete($existingReview->image_path);
        } elseif ($existingReview && $newlyUploadedPath && $existingReview->image_path) {
            Storage::disk('public')->delete($existingReview->image_path);
        }

        $reviewerName = Auth::check() ? Auth::user()->name : $order->customer_name;

        $savedReview = Review::updateOrCreate(
            [
                'product_id' => $this->product->id,
                'order_id' => $order->id,
            ],
            [
                'user_id' => Auth::id() ?? $order->user_id,
                'customer_name' => $reviewerName,
                'rating' => $this->reviewRating,
                'comment' => trim($this->reviewComment) !== '' ? trim($this->reviewComment) : null,
                'image_path' => $storedPhotoPath,
                'moderation_status' => $status,
                'moderation_note' => $moderationNote,
                'is_verified_purchase' => true,
            ]
        );

        if ($useAsyncQueue) {
            ModerateReviewJob::dispatch($savedReview->id);
        }

        $this->product->recalculateRating();
        $this->product->refresh();

        $this->reviewPhoto = null;
        $this->removeExistingReviewPhoto = false;
        $this->resolveEligibleOrder();

        if ($useAsyncQueue) {
            $this->dispatch('toast', message: 'Terima kasih! Ulasan dan foto Anda sedang diverifikasi otomatis sebelum tayang.', type: 'success');
        } elseif ($status === 'flagged') {
            $this->dispatch('toast', message: 'Terima kasih! Ulasan Anda sedang diperiksa singkat oleh admin sebelum tayang.', type: 'success');
        } else {
            $this->dispatch('toast', message: "Terima kasih! Ulasan bintang {$this->reviewRating} Anda berhasil diterbitkan.", type: 'success');
        }
    }

    public function openAllReviews(string $filter = 'all'): void
    {
        $this->reviewFilter = $filter;
        $this->showAllReviewsModal = true;
    }

    public function openLightbox(string $path): void
    {
        $this->lightboxImageUrl = '/storage/' . ltrim($path, '/');
    }

    private function resolveEligibleOrder(): void
    {
        $this->eligibleOrderId = null;
        $this->eligibleOrderCode = null;
        $this->editingReviewId = null;
        $this->existingReviewPhotoPath = null;

        $query = Order::where('order_status', 'completed')
            ->whereHas('items', fn($q) => $q->where('product_id', $this->product->id));

        if ($this->verifyOrderCode !== '') {
            $query->where('order_code', $this->verifyOrderCode);
        } elseif (Auth::check() && ! Auth::user()->isAdmin()) {
            $user = Auth::user();
            $query->where(function ($q) use ($user) {
                $q->where('user_id', $user->id);
                if ($user->phone) {
                    $q->orWhere('customer_phone', $user->phone);
                }
            });
        } elseif (session('last_customer_phone')) {
            $query->where('customer_phone', session('last_customer_phone'));
        } else {
            return;
        }

        $candidateOrders = $query->latest()->limit(10)->get();
        if ($candidateOrders->isEmpty()) {
            return;
        }

        $existingReviews = Review::where('product_id', $this->product->id)
            ->whereIn('order_id', $candidateOrders->pluck('id'))
            ->get()
            ->keyBy('order_id');

        $selectedOrder = $candidateOrders->first(fn($o) => ! $existingReviews->has($o->id))
            ?? $candidateOrders->first();

        if ($selectedOrder) {
            $this->eligibleOrderId = $selectedOrder->id;
            $this->eligibleOrderCode = $selectedOrder->order_code;

            $prevReview = $existingReviews->get($selectedOrder->id);
            if ($prevReview) {
                $this->editingReviewId = $prevReview->id;
                $this->reviewRating = (int) $prevReview->rating;
                $this->reviewComment = $prevReview->comment ?? '';
                $this->existingReviewPhotoPath = $prevReview->image_path;
            }
        }
    }

    public function render(CartService $cartService)
    {
        $selectedUnit = $this->product->units->firstWhere('id', $this->selectedUnitId);
        $maxAvailable = ($selectedUnit && $selectedUnit->conversion_qty > 0)
            ? (int) floor($this->product->stock_qty / $selectedUnit->conversion_qty)
            : 0;

        $cart = $cartService->getCart();
        $totalCartItems = (int) ($cart['total_items'] ?? 0);

        $highlightReviews = $this->product->approvedReviews()
            ->orderByRaw('image_path IS NOT NULL DESC')
            ->orderByDesc('rating')
            ->latest()
            ->limit(3)
            ->get();

        $starCountsRaw = $this->product->approvedReviews()
            ->selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        $starBreakdown = [];
        for ($s = 5; $s >= 1; $s--) {
            $starBreakdown[$s] = (int) ($starCountsRaw[$s] ?? 0);
        }

        $allReviews = collect();
        if ($this->showAllReviewsModal) {
            $allReviews = $this->product->approvedReviews()
                ->when($this->reviewFilter === 'photo', fn($q) => $q->whereNotNull('image_path'))
                ->when(in_array($this->reviewFilter, ['5', '4', '3', '2', '1'], true), fn($q) => $q->where('rating', (int) $this->reviewFilter))
                ->limit(60)
                ->get();
        }

        return view('livewire.product-detail', [
            'selectedUnit' => $selectedUnit,
            'maxAvailable' => $maxAvailable,
            'totalCartItems' => $totalCartItems,
            'highlightReviews' => $highlightReviews,
            'starBreakdown' => $starBreakdown,
            'allReviews' => $allReviews,
        ]);
    }
}