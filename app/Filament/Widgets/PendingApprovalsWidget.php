<?php

namespace App\Filament\Widgets;

use App\Models\ProductReview;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;

class PendingApprovalsWidget extends Widget
{
    protected string $view = 'filament.widgets.pending-approvals';

    protected function getViewData(): array
    {
        return [
            'reviews' => ProductReview::where('is_approved', false)
                ->with(['product', 'user'])
                ->latest('created_at')
                ->limit(8)
                ->get(),
        ];
    }

    public function approveReview(int $reviewId): void
    {
        $review = ProductReview::find($reviewId);

        if (! $review) {
            return;
        }

        $review->update(['is_approved' => true]);

        Notification::make()
            ->title('Yorum onaylandı')
            ->success()
            ->send();
    }

    public function rejectReview(int $reviewId): void
    {
        $review = ProductReview::find($reviewId);

        if (! $review) {
            return;
        }

        $review->delete();

        Notification::make()
            ->title('Yorum silindi')
            ->success()
            ->send();
    }
}
