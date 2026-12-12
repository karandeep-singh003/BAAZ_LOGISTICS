<?php

namespace App\Filament\Resources\Shipments\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ShipmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('awb')
                    ->required(),
                TextInput::make('lr_number'),
                Select::make('customer_id')
                    ->relationship('customer', 'id'),
                TextInput::make('service_code')
                    ->required(),
                TextInput::make('status')
                    ->required()
                    ->default('booked'),
                TextInput::make('origin_pincode')
                    ->required(),
                TextInput::make('origin_city')
                    ->required(),
                TextInput::make('destination_pincode')
                    ->required(),
                TextInput::make('destination_city')
                    ->required(),
                TextInput::make('consignor_name')
                    ->required(),
                TextInput::make('consignee_name')
                    ->required(),
                TextInput::make('consignee_phone')
                    ->tel(),
                TextInput::make('consignee_address'),
                TextInput::make('pieces')
                    ->required()
                    ->numeric()
                    ->default(1),
                TextInput::make('actual_weight')
                    ->required()
                    ->numeric(),
                TextInput::make('chargeable_weight')
                    ->required()
                    ->numeric(),
                TextInput::make('declared_value')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('invoice_number'),
                TextInput::make('eway_bill_no'),
                DateTimePicker::make('eway_bill_valid_until'),
                TextInput::make('vehicle_number'),
                Select::make('vehicle_type_id')
                    ->relationship('vehicleType', 'name'),
                Toggle::make('is_temperature_controlled')
                    ->required(),
                TextInput::make('temperature_range'),
                DateTimePicker::make('booked_at')
                    ->required(),
                DateTimePicker::make('picked_up_at'),
                DateTimePicker::make('expected_delivery_at'),
                DateTimePicker::make('delivered_at'),
                TextInput::make('pod_received_by'),
                TextInput::make('freight_amount')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('booking_source')
                    ->required()
                    ->default('portal'),
                Textarea::make('remarks')
                    ->columnSpanFull(),
            ]);
    }
}
