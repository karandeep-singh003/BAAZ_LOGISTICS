<?php

namespace App\Filament\Resources\PickupRequests\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class PickupRequestInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('reference'),
                TextEntry::make('customer.id')
                    ->label('Customer')
                    ->placeholder('-'),
                TextEntry::make('name'),
                TextEntry::make('company')
                    ->placeholder('-'),
                TextEntry::make('phone'),
                TextEntry::make('email')
                    ->label('Email address')
                    ->placeholder('-'),
                TextEntry::make('pickup_address'),
                TextEntry::make('pickup_pincode'),
                TextEntry::make('destination_pincode')
                    ->placeholder('-'),
                TextEntry::make('pickup_date')
                    ->date(),
                TextEntry::make('slot'),
                TextEntry::make('service_code'),
                TextEntry::make('pieces')
                    ->numeric(),
                TextEntry::make('weight')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('notes')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('status'),
                IconEntry::make('whatsapp_opt_in')
                    ->boolean(),
                TextEntry::make('consent_id')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
