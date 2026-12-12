<?php

namespace App\Filament\Resources\Consents\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ConsentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('uuid')
                    ->label('UUID')
                    ->required(),
                TextInput::make('purpose')
                    ->required(),
                TextInput::make('notice_version')
                    ->required(),
                TextInput::make('subject_email')
                    ->email(),
                TextInput::make('subject_phone')
                    ->tel(),
                Toggle::make('granted')
                    ->required(),
                TextInput::make('channel')
                    ->required()
                    ->default('web'),
                TextInput::make('locale')
                    ->required()
                    ->default('en'),
                TextInput::make('ip_hash'),
                TextInput::make('user_agent'),
                DateTimePicker::make('granted_at')
                    ->required(),
                DateTimePicker::make('withdrawn_at'),
            ]);
    }
}
