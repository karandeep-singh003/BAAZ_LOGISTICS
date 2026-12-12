<?php

namespace App\Filament\Resources\Facilities\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class FacilityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('city')
                    ->required(),
                TextInput::make('state')
                    ->required(),
                TextInput::make('type')
                    ->required(),
                TextInput::make('area_sqft')
                    ->required()
                    ->numeric(),
                TextInput::make('docks')
                    ->required()
                    ->numeric()
                    ->default(0),
                \Filament\Forms\Components\TagsInput::make('features'),
                TextInput::make('temperature_range'),
                FileUpload::make('image')
                    ->image(),
                TextInput::make('sort')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }
}
