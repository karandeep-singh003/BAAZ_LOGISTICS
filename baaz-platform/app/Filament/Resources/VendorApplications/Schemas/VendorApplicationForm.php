<?php

namespace App\Filament\Resources\VendorApplications\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class VendorApplicationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('reference')
                    ->required(),
                TextInput::make('applicant_type')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                TextInput::make('company'),
                TextInput::make('phone')
                    ->tel()
                    ->required(),
                TextInput::make('email')
                    ->label('Email address')
                    ->email(),
                TextInput::make('city')
                    ->required(),
                TextInput::make('state')
                    ->required(),
                TextInput::make('pan'),
                TextInput::make('gstin'),
                TextInput::make('vehicle_count')
                    ->required()
                    ->numeric()
                    ->default(1),
                \Filament\Forms\Components\TagsInput::make('vehicle_types'),
                \Filament\Forms\Components\TagsInput::make('preferred_routes'),
                Toggle::make('has_gps')
                    ->required(),
                \Filament\Forms\Components\Textarea::make('documents')->rows(4)->disabled()->dehydrated(false)->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $state)->columnSpanFull(),
                TextInput::make('status')
                    ->required()
                    ->default('submitted'),
                Textarea::make('admin_notes')
                    ->columnSpanFull(),
                TextInput::make('locale')
                    ->required()
                    ->default('en'),
                Select::make('consent_id')
                    ->relationship('consent', 'id'),
            ]);
    }
}
