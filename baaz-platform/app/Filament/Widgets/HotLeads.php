<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class HotLeads extends TableWidget
{
    /** Business and lead figures are for the owner only (operations staff see their own screens). */
    public static function canView(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    protected static ?int $sort = 10;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Call these first: new hot & warm leads';

    public function table(Table $table): Table
    {
        return $table
            ->query(Lead::query()->whereIn('grade', ['hot', 'warm'])->where('status', 'new')->orderByDesc('score'))
            ->paginated([5])
            ->recordUrl(fn (Lead $r) => LeadResource::getUrl('view', ['record' => $r]))
            ->columns([
                TextColumn::make('reference')->weight('bold'),
                TextColumn::make('name')->description(fn (Lead $r) => $r->company),
                TextColumn::make('phone')->copyable(),
                TextColumn::make('service_code')->label('Service')->badge()->color('gray'),
                TextColumn::make('monthly_volume')->label('Volume / month'),
                TextColumn::make('score')->suffix('/100'),
                TextColumn::make('grade')->badge()->color(fn ($state) => $state === 'hot' ? 'danger' : 'warning'),
                TextColumn::make('utm_source')->label('Source'),
                TextColumn::make('created_at')->since(),
            ]);
    }
}
