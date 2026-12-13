<?php

namespace App\Filament\Widgets;

use App\Models\DataRequest;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Shipment;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BusinessOverview extends StatsOverviewWidget
{
    /** Business and lead figures are for the owner only (operations staff see their own screens). */
    public static function canView(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $leads7 = Lead::where('created_at', '>=', now()->subDays(7))->count();
        $hot = Lead::where('grade', 'hot')->where('status', 'new')->count();
        $daily = collect(range(13, 0))->map(fn ($d) => Lead::whereDate('created_at', now()->subDays($d))->count())->all();
        $active = Shipment::whereNotIn('status', ['delivered', 'rto'])->count();
        $exceptions = Shipment::where('status', 'exception')->count();
        $freight = (int) Shipment::where('booked_at', '>=', now()->subDays(30))->sum('freight_amount');
        $due = (int) Invoice::where('status', '!=', 'paid')->sum('total');
        $overdue = Invoice::where('status', '!=', 'paid')->where('due_date', '<', now())->count();
        $privacy = DataRequest::whereNotIn('status', ['resolved', 'rejected'])->count();

        $today = Shipment::whereDate('booked_at', today())->count();
        $yesterday = Shipment::whereDate('booked_at', today()->subDay())->count();
        $hourly = collect(range(13, 0))->map(fn ($d) => Shipment::whereDate('booked_at', now()->subDays($d))->count())->all();

        return [
            Stat::make('Shipments booked today', $today)->description(($today >= $yesterday ? '▲ ' : '▼ ').abs($today - $yesterday).' vs yesterday ('.$yesterday.')')->descriptionIcon('heroicon-m-calendar-days')->color($today >= $yesterday ? 'success' : 'warning')->chart($hourly),
            Stat::make('New leads (7 days)', $leads7)->description($hot.' hot leads waiting')->descriptionIcon('heroicon-m-fire')->color($hot ? 'danger' : 'success')->chart($daily),
            Stat::make('Active shipments', $active)->description($exceptions ? $exceptions.' delayed: action needed' : 'All on track')->descriptionIcon($exceptions ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-circle')->color($exceptions ? 'warning' : 'success'),
            Stat::make('Freight booked (30 days)', inr($freight))->description('incl. GST, all customers')->descriptionIcon('heroicon-m-banknotes'),
            Stat::make('Receivables', inr($due))->description($overdue.' invoices overdue')->descriptionIcon('heroicon-m-clock')->color($overdue ? 'danger' : 'gray'),
            Stat::make('Open privacy requests', $privacy)->description('DPDP: respond within 30 days')->descriptionIcon('heroicon-m-shield-check')->color($privacy ? 'warning' : 'success'),
        ];
    }
}
