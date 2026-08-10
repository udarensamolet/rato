<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OrderStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $byStatus = Order::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $count = fn (OrderStatus $status): int => (int) ($byStatus[$status->value] ?? 0);

        return [
            Stat::make('Общо поръчки', (string) $byStatus->sum())
                ->description('Всички записани поръчки')
                ->descriptionIcon(OrderStatus::Completed->icon())
                ->color('gray'),

            Stat::make('Нови', (string) $count(OrderStatus::New))
                ->description('Чакат първи отговор')
                ->descriptionIcon(OrderStatus::New->icon())
                ->color(OrderStatus::New->color()),

            Stat::make('В изпълнение', (string) $count(OrderStatus::InProduction))
                ->description('Тонират се или се подготвят')
                ->descriptionIcon(OrderStatus::InProduction->icon())
                ->color(OrderStatus::InProduction->color()),

            Stat::make('Готови', (string) $count(OrderStatus::Ready))
                ->description('Чакат клиента')
                ->descriptionIcon(OrderStatus::Ready->icon())
                ->color(OrderStatus::Ready->color()),
        ];
    }
}
