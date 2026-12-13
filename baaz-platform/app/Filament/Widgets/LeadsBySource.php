<?php

namespace App\Filament\Widgets;

use App\Models\Lead;
use Filament\Widgets\ChartWidget;

/** Which campaigns and pages bring enquiries (first-touch attribution, last 60 days). */
class LeadsBySource extends ChartWidget
{
    /** Business and lead figures are for the owner only (operations staff see their own screens). */
    public static function canView(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 7];

    protected static ?int $sort = 8;

    protected ?string $heading = 'Leads by source (60 days)';

    protected ?string $description = 'First-touch UTM source; hot leads in red.';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $rows = Lead::where('created_at', '>=', now()->subDays(60))
            ->selectRaw("coalesce(utm_source, 'direct') src, count(*) total, sum(grade = 'hot') hot")
            ->groupBy('src')->orderByDesc('total')->get();

        return [
            'labels' => $rows->pluck('src')->all(),
            'datasets' => [
                ['label' => 'All leads', 'data' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all(), 'backgroundColor' => '#0b2a6b'],
                ['label' => 'Hot', 'data' => $rows->pluck('hot')->map(fn ($v) => (int) $v)->all(), 'backgroundColor' => '#d64545'],
            ],
        ];
    }
}
