<?php

namespace App\Filament\Widgets;

use App\Models\Campaign;
use App\Models\DriverTrip;
use App\Models\Lead;
use App\Models\Shipment;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** One line on each department: sales, marketing, fleet, service. */
class TeamPulse extends StatsOverviewWidget
{
    public static function canView(): bool { return (bool) auth()->user()?->isAdmin(); }

    protected static ?int $sort = 4;

    protected ?string $heading = 'Team pulse';

    protected function getStats(): array
    {
        $open = Lead::whereNotIn('status', ['won', 'lost']);
        $won = Lead::where('status', 'won')->count();
        $closed = Lead::whereIn('status', ['won', 'lost'])->count();
        $spend = (int) Campaign::sum('spend');
        $paid = Lead::whereIn('utm_campaign', Campaign::pluck('utm_campaign'))->count();
        $road = DriverTrip::where('status', 'in_progress')->count();
        $todayDone = DriverTrip::where('status', 'completed')->whereDate('completed_at', today())->count();
        $delivered30 = Shipment::where('status', 'delivered')->where('delivered_at', '>=', now()->subDays(30));
        $total30 = (clone $delivered30)->count();
        $ontime = $total30 ? round((clone $delivered30)->whereColumn('delivered_at', '<=', 'expected_delivery_at')->count() * 100 / $total30, 1) : 0;
        $trend = collect(range(13, 0))->map(fn ($d) => Shipment::whereDate('delivered_at', now()->subDays($d))->count())->all();

        return [
            Stat::make('Sales pipeline', inr_short((int) (clone $open)->sum('deal_value')).'/mo')->description((clone $open)->count().' open · win rate '.($closed ? round($won * 100 / $closed) : 0).'%')->descriptionIcon('heroicon-m-arrow-trending-up')->color('primary'),
            Stat::make('Marketing spend', inr_short($spend))->description('Cost per lead '.($paid ? inr((int) round($spend / $paid)) : '—'))->descriptionIcon('heroicon-m-megaphone')->color('info'),
            Stat::make('Drivers on the road', $road)->description($todayDone.' trips completed today')->descriptionIcon('heroicon-m-truck')->color('success'),
            Stat::make('On-time delivery (30 days)', $ontime.'%')->description($total30.' delivered')->descriptionIcon('heroicon-m-clock')->color($ontime >= 95 ? 'success' : 'warning')->chart($trend),
        ];
    }
}
