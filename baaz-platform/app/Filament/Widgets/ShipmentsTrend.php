<?php

namespace App\Filament\Widgets;

use App\Models\Shipment;
use Filament\Widgets\ChartWidget;

/** Bookings vs deliveries, last 30 days. */
class ShipmentsTrend extends ChartWidget
{
    public static function canView(): bool { return (bool) auth()->user()?->isStaff(); }

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 8];

    protected ?string $heading = 'Shipments, last 30 days';

    protected ?string $description = 'Booked vs delivered per day';

    protected ?string $maxHeight = '280px';

    protected function getType(): string { return 'line'; }

    protected function getData(): array
    {
        $from = now()->subDays(29)->startOfDay();
        $booked = Shipment::where('booked_at', '>=', $from)->selectRaw('date(booked_at) d, count(*) c')->groupBy('d')->pluck('c', 'd');
        $delivered = Shipment::where('delivered_at', '>=', $from)->selectRaw('date(delivered_at) d, count(*) c')->groupBy('d')->pluck('c', 'd');
        $days = collect(range(29, 0))->map(fn ($i) => now()->subDays($i));

        return [
            'labels' => $days->map(fn ($d) => $d->format('d M'))->all(),
            'datasets' => [
                ['label' => 'Booked', 'data' => $days->map(fn ($d) => (int) ($booked[$d->toDateString()] ?? 0))->all(), 'borderColor' => '#0b2a6b', 'backgroundColor' => 'rgba(11,42,107,.12)', 'fill' => true, 'tension' => .35, 'pointRadius' => 2],
                ['label' => 'Delivered', 'data' => $days->map(fn ($d) => (int) ($delivered[$d->toDateString()] ?? 0))->all(), 'borderColor' => '#1f9d6b', 'backgroundColor' => 'rgba(31,157,107,.10)', 'fill' => true, 'tension' => .35, 'pointRadius' => 2],
            ],
        ];
    }
}
