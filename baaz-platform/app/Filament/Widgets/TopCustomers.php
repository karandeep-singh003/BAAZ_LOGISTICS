<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Customer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class TopCustomers extends TableWidget
{
    public static function canView(): bool { return (bool) auth()->user()?->isAdmin(); }

    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 6];

    protected static ?string $heading = 'Top customers, last 90 days';

    public function table(Table $table): Table
    {
        $since = now()->subDays(90);

        return $table
            ->query(Customer::query()
                ->withCount(['shipments as shipments_90' => fn (Builder $q) => $q->where('booked_at', '>=', $since)])
                ->withSum(['shipments as freight_90' => fn (Builder $q) => $q->where('booked_at', '>=', $since)], 'freight_amount')
                ->orderByDesc('freight_90'))
            ->paginated(false)->defaultPaginationPageOption(6)
            ->recordUrl(fn (Customer $r) => CustomerResource::getUrl('view', ['record' => $r]))
            ->columns([
                TextColumn::make('company_name')->label('Customer')->weight('bold')->description(fn (Customer $r) => $r->city.' · '.$r->account_manager),
                TextColumn::make('shipments_90')->label('Shipments')->alignEnd(),
                TextColumn::make('freight_90')->label('Freight')->formatStateUsing(fn ($state) => inr_short((int) $state))->alignEnd()->weight('bold')->color('success'),
            ]);
    }
}
