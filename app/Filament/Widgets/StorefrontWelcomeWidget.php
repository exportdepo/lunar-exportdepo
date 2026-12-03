<?php

namespace App\Filament\Widgets;

use App\Models\ContactMessage;
use App\Models\ProductReview;
use Filament\Widgets\Widget;
use Lunar\Admin\Filament\Resources\OrderResource;
use Lunar\Admin\Filament\Resources\ProductReviewResource;
use Lunar\Admin\Filament\Resources\ProductVariantResource;
use Lunar\Models\Currency;
use Lunar\Models\Order;
use Lunar\Models\ProductVariant;

class StorefrontWelcomeWidget extends Widget
{
    protected string $view = 'filament.widgets.storefront-welcome';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        return [
            'pendingOrders' => $this->pendingOrders(),
            'pendingReviews' => $this->pendingReviews(),
            'unreadMessages' => $this->unreadMessages(),
            'lowStockVariants' => $this->lowStockVariants(),
            'currencyCode' => Currency::getDefault()?->code ?? 'TRY',
            'links' => $this->links(),
        ];
    }

    public function pendingOrders(): int
    {
        return Order::whereNotNull('placed_at')
            ->where('status', '!=', 'dispatched')
            ->count();
    }

    public function pendingReviews(): int
    {
        return ProductReview::where('is_approved', false)->count();
    }

    public function unreadMessages(): int
    {
        return ContactMessage::where('is_read', false)->count();
    }

    public function lowStockVariants(): int
    {
        return ProductVariant::where('stock', '<=', 5)->count();
    }

    protected function links(): array
    {
        return [
            [
                'label' => 'Siparişler',
                'url' => OrderResource::getUrl('index'),
                'icon' => 'bag',
            ],
            [
                'label' => 'Yorumları Onayla',
                'url' => ProductReviewResource::getUrl('index'),
                'icon' => 'chat',
            ],
            [
                'label' => 'Düşük Stoklu Varyantlar',
                'url' => ProductVariantResource::getUrl('index'),
                'icon' => 'tag',
            ],
        ];
    }
}
