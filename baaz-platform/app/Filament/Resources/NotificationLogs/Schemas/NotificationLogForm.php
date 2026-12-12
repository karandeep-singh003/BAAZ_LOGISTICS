<?php

namespace App\Filament\Resources\NotificationLogs\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class NotificationLogForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('channel')
                    ->required(),
                TextInput::make('recipient')
                    ->required(),
                TextInput::make('template')
                    ->required(),
                \Filament\Forms\Components\Textarea::make('payload')->rows(4)->disabled()->dehydrated(false)->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $state)->columnSpanFull(),
                TextInput::make('driver')
                    ->required(),
                TextInput::make('status')
                    ->required()
                    ->default('logged'),
                TextInput::make('notifiable_type'),
                TextInput::make('notifiable_id')
                    ->numeric(),
                Textarea::make('error')
                    ->columnSpanFull(),
            ]);
    }
}
