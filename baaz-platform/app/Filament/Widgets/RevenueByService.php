<?php

namespace App\Filament\Widgets;

use App\Models\Shipment;
use Filament\Widgets\ChartWidget;

/** Freight booked per service, last 90 days (₹ lakh). */
class RevenueByService extends ChartWidget
{
    public static function canView(): bool { return (bool) auth()->user()?->isAdmin(); }

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 6];

    protected ?string $heading = 'Freight by service, last 90 days';

    protected ?string $description = '₹ lakh, incl. GST';

    protected ?string $maxHeight = '260px';

    protected function getType(): string { return 'bar'; }

    protected function getData(): array
    {
        $rows = Shipment::where('booked_at', '>=', now()->subDays(90))->selectRaw('service_code, sum(freight_amount) amt')->groupBy('service_code')->orderByDesc('amt')->pluck('amt', 'service_code');

        return [
            'labels' => $rows->keys()->map(fn ($k) => Shipment::SERVICES[$k] ?? $k)->all(),
            'datasets' => [[
                'label' => '₹ lakh',
                'data' => $rows->values()->map(fn ($v) => round($v / 100000, 1))->all(),
                'backgroundColor' => ['#0b2a6b', '#ffb547', '#1f9d6b', '#7b4fd6', '#2f7dd1', '#d64545'],
                'hoverBackgroundColor' => ['#5b77b8', '#ffd28c', '#6cc9a2', '#ad92ea', '#7fb0e6', '#ea8f8f'],
                'borderRadius' => 8,
            ]],
        ];
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['display' => false]], 'indexAxis' => 'y'];
    }
}
