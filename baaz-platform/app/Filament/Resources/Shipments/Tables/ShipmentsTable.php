<?php

namespace App\Filament\Resources\Shipments\Tables;

use App\Models\Shipment;
use App\Models\ShipmentEvent;
use App\Services\Notifier;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ShipmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('booked_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('customer'))
            ->columns([
                TextColumn::make('awb')->label('AWB')->searchable()->weight('bold')->copyable()->description(fn (Shipment $r) => $r->lr_number),
                TextColumn::make('customer.company_name')->label('Customer')->searchable()->limit(24),
                TextColumn::make('origin_city')->label('Route')->formatStateUsing(fn ($state, Shipment $r) => $r->origin_city.' → '.$r->destination_city)->searchable(['origin_city', 'destination_city']),
                TextColumn::make('service_code')->label('Service')->badge()->color('gray'),
                IconColumn::make('is_temperature_controlled')->label('Cold')->boolean()->trueIcon('heroicon-o-sparkles')->falseIcon('heroicon-o-minus')->falseColor('gray')->toggleable(),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn ($state) => Shipment::STATUSES[$state]['label'] ?? $state)
                    ->color(fn ($state) => ['delivered' => 'success', 'exception' => 'danger', 'out_for_delivery' => 'warning', 'booked' => 'gray'][$state] ?? 'info'),
                TextColumn::make('chargeable_weight')->label('Kg')->numeric(0)->alignEnd()->toggleable(),
                TextColumn::make('freight_amount')->label('Freight')->formatStateUsing(fn ($state) => inr($state))->alignEnd()->sortable(),
                TextColumn::make('booked_at')->dateTime('d M, H:i')->sortable(),
                TextColumn::make('expected_delivery_at')->label('ETA')->date('d M')->toggleable(),
                TextColumn::make('booking_source')->label('Via')->badge()->color('gray')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options(collect(Shipment::STATUSES)->map(fn ($s) => $s['label'])->all())->multiple(),
                SelectFilter::make('service_code')->label('Service')->options(Shipment::SERVICES),
                SelectFilter::make('customer')->relationship('customer', 'company_name'),
            ])
            ->recordActions([
                Action::make('update')->label('Add status')->icon('heroicon-o-map-pin')->color('warning')
                    ->schema([
                        Select::make('status')->options(collect(Shipment::STATUSES)->map(fn ($s) => $s['label'])->all())->required(),
                        TextInput::make('location')->required(),
                        TextInput::make('description')->required()->default('Status updated by control tower'),
                    ])
                    ->action(function (Shipment $record, array $data, Notifier $notifier) {
                        ShipmentEvent::create($data + ['shipment_id' => $record->id, 'occurred_at' => now()]);
                        $record->update(['status' => $data['status']] + ($data['status'] === 'delivered' ? ['delivered_at' => now()] : []));
                        if (in_array($data['status'], ['picked_up', 'out_for_delivery', 'delivered'], true) && $record->consignee_phone) {
                            $notifier->whatsapp($record->consignee_phone, 'shipment_'.$data['status'], ['awb' => $record->awb, 'destination' => $record->destination_city, 'date' => now()->format('d M Y')], $record);
                        }
                        Notification::make()->title('Status updated; customer notified (log channel)')->success()->send();
                    }),
                ViewAction::make(),
                EditAction::make(),
            ]);
    }
}
