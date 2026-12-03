<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;
use Lunar\Models\Currency;
use Lunar\Models\Order;

class OrderFulfilmentWidget extends Widget
{
    protected string $view = 'filament.widgets.order-fulfilment';

    public string $period = 'weekly';

    protected function getViewData(): array
    {
        [$from, $to, $label] = $this->periodRange();

        $orders = Order::whereNotNull('placed_at')
            ->whereBetween('placed_at', [$from, $to])
            ->get();

        $totalOrders = $orders->count();
        $dispatchedOrders = $orders->where('status', 'dispatched')->count();
        $progress = $totalOrders > 0 ? (int) round(($dispatchedOrders / $totalOrders) * 100) : 0;

        // Query builder sum works on the raw (cent) column and avoids the
        // Price cast on the `total` attribute.
        $turnoverCents = (int) Order::whereNotNull('placed_at')
            ->whereBetween('placed_at', [$from, $to])
            ->sum('total');

        $currencyCode = $orders->isNotEmpty()
            ? ($orders->first()->currency_code ?? Currency::getDefault()?->code ?? 'TRY')
            : (Currency::getDefault()?->code ?? 'TRY');

        return [
            'period' => $this->period,
            'periodLabel' => $label,
            'totalOrders' => $totalOrders,
            'dispatchedOrders' => $dispatchedOrders,
            'progress' => $progress,
            'turnover' => $turnoverCents / 100,
            'currencyCode' => $currencyCode,
        ];
    }

    public function setPeriod(string $period): void
    {
        $this->period = $period;
    }

    protected function periodRange(): array
    {
        $now = now();

        if ($this->period === 'monthly') {
            return [
                $now->clone()->startOfMonth(),
                $now->clone()->endOfMonth(),
                'Bu Ay',
            ];
        }

        return [
            $now->clone()->startOfWeek(),
            $now->clone()->endOfWeek(),
            'Bu Hafta',
        ];
    }
}
