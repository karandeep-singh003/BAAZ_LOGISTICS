<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Shipments\ShipmentResource;
use App\Models\Shipment;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Delayed shipments and e-way bills expiring within a day: the control tower's to-do list. */
class NeedsAttention extends TableWidget
{
    public static function canView(): bool { return (bool) auth()->user()?->isStaff(); }

    protected static ?int $sort = 7;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Needs attention: delays and expiring e-way bills';

    public function table(Table $table): Table
    {
        return $table
            ->query(Shipment::query()->with('customer:id,company_name')->where(fn ($q) => $q->where('status', 'exception')
                ->orWhere(fn ($w) => $w->whereNotIn('status', ['delivered', 'rto'])->whereNotNull('eway_bill_valid_until')->where('eway_bill_valid_until', '<=', now()->addDay())))
                ->orderBy('expected_delivery_at'))
            ->paginated([5, 10])->defaultPaginationPageOption(5)
            ->emptyStateHeading('All clear')->emptyStateDescription('No delays or expiring e-way bills right now.')->emptyStateIcon('heroicon-o-face-smile')
            ->recordUrl(fn (Shipment $r) => ShipmentResource::getUrl('view', ['record' => $r]))
            ->columns([
                TextColumn::make('awb')->label('AWB')->weight('bold')->copyable(),
                TextColumn::make('customer.company_name')->label('Customer')->limit(26),
                TextColumn::make('origin_city')->label('Route')->formatStateUsing(fn ($s, Shipment $r) => $r->origin_city.' → '.$r->destination_city),
                TextColumn::make('status'),
                TextColumn::make('reason')->label('Why')->state(fn (Shipment $r) => $r->status === 'exception' ? 'Delayed' : ($r->eway_bill_valid_until->isPast() ? 'E-way bill expired ' : 'E-way bill expires ').$r->eway_bill_valid_until->diffForHumans())
                    ->badge()->color(fn (Shipment $r) => $r->status === 'exception' || $r->eway_bill_valid_until?->isPast() ? 'danger' : 'warning'),
                TextColumn::make('expected_delivery_at')->label('ETA')->date('d M'),
            ]);
    }
}
