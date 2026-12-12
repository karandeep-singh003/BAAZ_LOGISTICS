<?php

namespace App\Filament\Resources\JobApplications\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class JobApplicationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('reference')
                    ->required(),
                Select::make('job_opening_id')
                    ->relationship('jobOpening', 'title'),
                TextInput::make('name')
                    ->required(),
                TextInput::make('phone')
                    ->tel()
                    ->required(),
                TextInput::make('email')
                    ->label('Email address')
                    ->email(),
                TextInput::make('city')
                    ->required(),
                TextInput::make('language')
                    ->required()
                    ->default('hi'),
                TextInput::make('license_type'),
                TextInput::make('experience_years')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('preferred_routes'),
                TextInput::make('resume'),
                Textarea::make('message')
                    ->columnSpanFull(),
                Toggle::make('whatsapp_opt_in')
                    ->required(),
                TextInput::make('status')
                    ->required()
                    ->default('new'),
                TextInput::make('consent_id')
                    ->numeric(),
            ]);
    }
}
