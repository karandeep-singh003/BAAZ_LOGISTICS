<?php

namespace App\Filament\Resources\Shipments\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ShipmentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('awb'),
                TextEntry::make('lr_number')
                    ->placeholder('-'),
                TextEntry::make('customer.id')
                    ->label('Customer')
                    ->placeholder('-'),
                TextEntry::make('service_code'),
                TextEntry::make('status'),
                TextEntry::make('origin_pincode'),
                TextEntry::make('origin_city'),
                TextEntry::make('destination_pincode'),
                TextEntry::make('destination_city'),
                TextEntry::make('consignor_name'),
                TextEntry::make('consignee_name'),
                TextEntry::make('consignee_phone')
                    ->placeholder('-'),
                TextEntry::make('consignee_address')
                    ->placeholder('-'),
                TextEntry::make('pieces')
                    ->numeric(),
                TextEntry::make('actual_weight')
                    ->numeric(),
                TextEntry::make('chargeable_weight')
                    ->numeric(),
                TextEntry::make('declared_value')
                    ->numeric(),
                TextEntry::make('invoice_number')
                    ->placeholder('-'),
                TextEntry::make('eway_bill_no')
                    ->placeholder('-'),
                TextEntry::make('eway_bill_valid_until')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('vehicle_number')
                    ->placeholder('-'),
                TextEntry::make('vehicleType.name')
                    ->label('Vehicle type')
                    ->placeholder('-'),
                IconEntry::make('is_temperature_controlled')
                    ->boolean(),
                TextEntry::make('temperature_range')
                    ->placeholder('-'),
                TextEntry::make('booked_at')
                    ->dateTime(),
                TextEntry::make('picked_up_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('expected_delivery_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('delivered_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('pod_received_by')
                    ->placeholder('-'),
                TextEntry::make('freight_amount')
                    ->numeric(),
                TextEntry::make('booking_source'),
                TextEntry::make('remarks')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
