<?php

namespace App\Filament\Resources\JobApplications\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class JobApplicationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('reference'),
                TextEntry::make('jobOpening.title')
                    ->label('Job opening')
                    ->placeholder('-'),
                TextEntry::make('name'),
                TextEntry::make('phone'),
                TextEntry::make('email')
                    ->label('Email address')
                    ->placeholder('-'),
                TextEntry::make('city'),
                TextEntry::make('language'),
                TextEntry::make('license_type')
                    ->placeholder('-'),
                TextEntry::make('experience_years')
                    ->numeric(),
                TextEntry::make('preferred_routes')
                    ->placeholder('-'),
                TextEntry::make('resume')
                    ->placeholder('-'),
                TextEntry::make('message')
                    ->placeholder('-')
                    ->columnSpanFull(),
                IconEntry::make('whatsapp_opt_in')
                    ->boolean(),
                TextEntry::make('status'),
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
