<?php

namespace App\Filament\Widgets;

use App\Models\Lead;
use Filament\Widgets\ChartWidget;

/** Which landing pages convert (answers "kaunsa page leads la raha hai"). */
class LeadsByPage extends ChartWidget
{
    /** Business and lead figures are for the owner only (operations staff see their own screens). */
    public static function canView(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    protected static ?int $sort = 3;

    protected ?string $heading = 'Leads by landing page (60 days)';

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $rows = Lead::where('created_at', '>=', now()->subDays(60))
            ->selectRaw("coalesce(landing_page, '/') page, count(*) total")->groupBy('page')->orderByDesc('total')->take(7)->get();

        return [
            'labels' => $rows->pluck('page')->all(),
            'datasets' => [[
                'data' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all(),
                'backgroundColor' => ['#0b2a6b', '#ffb547', '#2f7dd1', '#1f9d6b', '#5b6b82', '#d64545', '#8a5200'],
            ]],
        ];
    }
}
