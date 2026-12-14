<?php

namespace App\Jobs;

use App\Models\Review;
use App\Services\ReviewModerationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ModerateReviewJob implements ShouldQueue
{
      use Queueable;

      public int $tries = 2;
      public int $timeout = 30;

      public function __construct(public int $reviewId) {}

      public function handle(ReviewModerationService $moderationService): void
      {
            $review = Review::with('product')->find($this->reviewId);

            if (! $review) {
                  return;
            }

            $moderation = $moderationService->evaluate($review->comment ?? '', $review->image_path);

            $nextStatus = match ($moderation['action']) {
                  'reject' => 'rejected',
                  'flag' => 'flagged',
                  default => 'approved',
            };

            $review->update([
                  'moderation_status' => $nextStatus,
                  'moderation_note' => $moderation['note'] ?? null,
            ]);

            $review->product?->recalculateRating();
      }
}