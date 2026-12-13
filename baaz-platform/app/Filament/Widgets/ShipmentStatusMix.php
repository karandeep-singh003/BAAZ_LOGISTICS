<?php

namespace App\Filament\Widgets;

use App\Models\Shipment;
use Filament\Widgets\ChartWidget;

/** Where the shipments on the road are right now. */
class ShipmentStatusMix extends ChartWidget
{
    public static function canView(): bool { return (bool) auth()->user()?->isStaff(); }

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 4];

    protected ?string $heading = 'On the road now';

    protected ?string $maxHeight = '280px';

    protected function getType(): string { return 'doughnut'; }

    protected function getData(): array
    {
        $rows = Shipment::whereNotIn('status', ['delivered', 'rto'])->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $colors = ['booked' => '#9aa7ba', 'picked_up' => '#2f7dd1', 'in_transit' => '#0b2a6b', 'at_hub' => '#7b4fd6', 'out_for_delivery' => '#ffb547', 'exception' => '#d64545'];
        $hover = ['booked' => '#c3cbd8', 'picked_up' => '#7fb0e6', 'in_transit' => '#5b77b8', 'at_hub' => '#ad92ea', 'out_for_delivery' => '#ffd28c', 'exception' => '#ea8f8f'];
        $keys = array_values(array_filter(array_keys($colors), fn ($k) => isset($rows[$k])));

        return [
            'labels' => array_map(fn ($k) => Shipment::STATUSES[$k]['label'], $keys),
            'datasets' => [[
                'data' => array_map(fn ($k) => (int) $rows[$k], $keys),
                'backgroundColor' => array_map(fn ($k) => $colors[$k], $keys),
                'hoverBackgroundColor' => array_map(fn ($k) => $hover[$k], $keys),
                'borderColor' => '#ffffff', 'borderWidth' => 3, 'hoverOffset' => 10,
            ]],
        ];
    }
}
