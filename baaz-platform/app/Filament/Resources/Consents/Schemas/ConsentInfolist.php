<?php

namespace App\Filament\Resources\Consents\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ConsentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('uuid')
                    ->label('UUID'),
                TextEntry::make('purpose'),
                TextEntry::make('notice_version'),
                TextEntry::make('subject_email')
                    ->placeholder('-'),
                TextEntry::make('subject_phone')
                    ->placeholder('-'),
                IconEntry::make('granted')
                    ->boolean(),
                TextEntry::make('channel'),
                TextEntry::make('locale'),
                TextEntry::make('ip_hash')
                    ->placeholder('-'),
                TextEntry::make('user_agent')
                    ->placeholder('-'),
                TextEntry::make('granted_at')
                    ->dateTime(),
                TextEntry::make('withdrawn_at')
                    ->dateTime()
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
