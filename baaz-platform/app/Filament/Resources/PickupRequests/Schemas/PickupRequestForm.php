<?php

namespace App\Filament\Resources\PickupRequests\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PickupRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('reference')
                    ->required(),
                Select::make('customer_id')
                    ->relationship('customer', 'id'),
                TextInput::make('name')
                    ->required(),
                TextInput::make('company'),
                TextInput::make('phone')
                    ->tel()
                    ->required(),
                TextInput::make('email')
                    ->label('Email address')
                    ->email(),
                TextInput::make('pickup_address')
                    ->required(),
                TextInput::make('pickup_pincode')
                    ->required(),
                TextInput::make('destination_pincode'),
                DatePicker::make('pickup_date')
                    ->required(),
                TextInput::make('slot')
                    ->required(),
                TextInput::make('service_code')
                    ->required()
                    ->default('ptl'),
                TextInput::make('pieces')
                    ->required()
                    ->numeric()
                    ->default(1),
                TextInput::make('weight')
                    ->numeric(),
                Textarea::make('notes')
                    ->columnSpanFull(),
                TextInput::make('status')
                    ->required()
                    ->default('requested'),
                Toggle::make('whatsapp_opt_in')
                    ->required(),
                TextInput::make('consent_id')
                    ->numeric(),
                \Filament\Forms\Components\Textarea::make('utm')->rows(4)->disabled()->dehydrated(false)->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $state)->columnSpanFull(),
            ]);
    }
}
