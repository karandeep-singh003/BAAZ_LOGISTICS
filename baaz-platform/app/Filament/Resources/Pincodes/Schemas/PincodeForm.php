<?php

namespace App\Filament\Resources\Pincodes\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PincodeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('pincode')
                    ->required(),
                TextInput::make('locality'),
                TextInput::make('city')
                    ->required(),
                TextInput::make('state')
                    ->required(),
                TextInput::make('region')
                    ->required(),
                TextInput::make('tier')
                    ->required()
                    ->default('metro'),
                TextInput::make('lat')
                    ->numeric(),
                TextInput::make('lng')
                    ->numeric(),
                Toggle::make('serviceable')
                    ->required(),
                Toggle::make('is_oda')
                    ->required(),
                Toggle::make('cod_available')
                    ->required(),
                Select::make('branch_id')
                    ->relationship('branch', 'name'),
            ]);
    }
}
