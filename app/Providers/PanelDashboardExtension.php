<?php

namespace App\Providers;

use App\Filament\Widgets\OrderFulfilmentWidget;
use App\Filament\Widgets\PendingApprovalsWidget;
use App\Filament\Widgets\StorefrontWelcomeWidget;
use Lunar\Admin\Support\Extending\BaseExtension;

class PanelDashboardExtension extends BaseExtension
{
    public function getChartWidgets(array $widgets): array
    {
        return [];
    }

    public function getOverviewWidgets(array $widgets): array
    {
        return [
            ...$widgets,
            StorefrontWelcomeWidget::class,
            OrderFulfilmentWidget::class,
            PendingApprovalsWidget::class,
        ];
    }
}
