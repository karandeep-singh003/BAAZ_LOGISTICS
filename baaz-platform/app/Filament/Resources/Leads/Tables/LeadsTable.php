<?php

namespace App\Filament\Resources\Leads\Tables;

use App\Filament\Resources\Leads\Schemas\LeadForm;
use App\Models\Lead;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class LeadsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('reference')->searchable()->weight('bold')->description(fn (Lead $r) => strtoupper($r->type)),
                TextColumn::make('name')->searchable()->description(fn (Lead $r) => $r->company),
                TextColumn::make('phone')->searchable()->copyable(),
                TextColumn::make('service_code')->label('Service')->badge()->color('gray'),
                TextColumn::make('lanes')->label('Lanes')->listWithLineBreaks()->limitList(2)->toggleable(),
                TextColumn::make('score')->sortable()->suffix('/100')->alignEnd(),
                TextColumn::make('grade')->badge()->color(fn ($state) => ['hot' => 'danger', 'warm' => 'warning', 'cold' => 'gray'][$state] ?? 'gray'),
                TextColumn::make('status')->badge()->color(fn ($state) => ['new' => 'info', 'won' => 'success', 'lost' => 'gray', 'proposal' => 'warning'][$state] ?? 'primary')
                    ->formatStateUsing(fn ($state) => LeadForm::STATUSES[$state] ?? $state),
                TextColumn::make('utm_source')->label('Source')->description(fn (Lead $r) => $r->utm_medium)->toggleable(),
                TextColumn::make('landing_page')->label('Landing page')->limit(28)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('assigned_to')->label('Owner')->placeholder('Unassigned')->toggleable(),
                TextColumn::make('created_at')->label('Received')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('grade')->options(['hot' => 'Hot', 'warm' => 'Warm', 'cold' => 'Cold']),
                SelectFilter::make('status')->options(LeadForm::STATUSES)->multiple(),
                SelectFilter::make('type')->options(['rfq' => 'RFQ', 'quote' => 'Instant quote', 'contact' => 'Contact', 'callback' => 'Callback']),
                SelectFilter::make('utm_source')->label('Source')->options(fn () => Lead::query()->distinct()->pluck('utm_source', 'utm_source')->filter()->all()),
            ])
            ->recordActions([
                Action::make('call')->icon('heroicon-o-phone')->url(fn (Lead $r) => 'tel:'.preg_replace('/\s/', '', $r->phone))->color('gray'),
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('assign')->label('Assign owner')->icon('heroicon-o-user-plus')
                        ->schema([Select::make('owner')->options(['Aditi Kulkarni' => 'Aditi Kulkarni', 'Karthik Rao' => 'Karthik Rao', 'Neha Bhatia' => 'Neha Bhatia'])->required()])
                        ->action(fn (Collection $records, array $data) => $records->each->update(['assigned_to' => $data['owner'], 'status' => 'contacted'])),
                ]),
            ]);
    }
}
