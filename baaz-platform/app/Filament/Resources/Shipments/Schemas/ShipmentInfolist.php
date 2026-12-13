<?php

namespace App\Filament\Resources\Shipments\Schemas;

use App\Models\Shipment;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ShipmentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Journey')->icon('heroicon-o-map')->columnSpan(2)->columns(3)->schema([
                TextEntry::make('awb')->label('AWB')->weight('bold')->size('lg')->copyable(),
                TextEntry::make('status'),
                TextEntry::make('service_code')->label('Service')->formatStateUsing(fn ($state) => Shipment::SERVICES[$state] ?? $state),
                TextEntry::make('origin_city')->label('From')->formatStateUsing(fn ($state, Shipment $r) => $r->origin_city.' ('.$r->origin_pincode.')')->icon('heroicon-o-arrow-up-right'),
                TextEntry::make('destination_city')->label('To')->formatStateUsing(fn ($state, Shipment $r) => $r->destination_city.' ('.$r->destination_pincode.')')->icon('heroicon-o-arrow-down-right'),
                TextEntry::make('customer.company_name')->label('Customer')->icon('heroicon-o-building-office'),
                TextEntry::make('booked_at')->dateTime('d M Y, h:i A'),
                TextEntry::make('expected_delivery_at')->label('Expected')->dateTime('d M Y'),
                TextEntry::make('delivered_at')->dateTime('d M Y, h:i A')->color('success'),
            ]),
            Section::make('Money')->icon('heroicon-o-banknotes')->schema([
                TextEntry::make('freight_amount')->label('Freight (incl. GST)')->size('lg'),
                TextEntry::make('declared_value'),
                TextEntry::make('booking_source')->label('Booked via'),
            ]),
            Section::make('Consignee')->icon('heroicon-o-user')->schema([
                TextEntry::make('consignor_name')->label('Consignor'),
                TextEntry::make('consignee_name')->label('Consignee')->weight('bold'),
                TextEntry::make('consignee_phone')->label('Phone')->copyable()->icon('heroicon-o-phone'),
                TextEntry::make('consignee_address')->label('Address'),
                TextEntry::make('pod_received_by')->label('POD signed by')->color('success'),
            ]),
            Section::make('Cargo')->icon('heroicon-o-cube')->columns(2)->schema([
                TextEntry::make('pieces')->numeric(),
                TextEntry::make('actual_weight')->suffix(' kg')->numeric(1),
                TextEntry::make('chargeable_weight')->suffix(' kg')->numeric(1),
                IconEntry::make('is_temperature_controlled')->label('Cold chain')->boolean(),
                TextEntry::make('temperature_range'),
                TextEntry::make('vehicle_number')->label('Vehicle'),
            ]),
            Section::make('Paperwork')->icon('heroicon-o-document-text')->schema([
                TextEntry::make('lr_number')->label('LR'),
                TextEntry::make('invoice_number'),
                TextEntry::make('eway_bill_no')->label('E-way bill')->fontFamily('mono'),
                TextEntry::make('eway_bill_valid_until')->label('E-way valid until')->dateTime('d M Y, h:i A')
                    ->color(fn ($state, Shipment $r) => $state && ! $r->isDelivered() && $r->eway_bill_valid_until->lte(now()->addDay()) ? 'danger' : 'gray'),
            ]),
            Section::make('Scan history')->icon('heroicon-o-clock')->columnSpanFull()->collapsible()->schema([
                RepeatableEntry::make('events')->hiddenLabel()->columns(4)->schema([
                    TextEntry::make('occurred_at')->hiddenLabel()->dateTime('d M, h:i A'),
                    TextEntry::make('status')->hiddenLabel(),
                    TextEntry::make('location')->hiddenLabel()->icon('heroicon-o-map-pin'),
                    TextEntry::make('description')->hiddenLabel(),
                ]),
            ]),
        ]);
    }
}
