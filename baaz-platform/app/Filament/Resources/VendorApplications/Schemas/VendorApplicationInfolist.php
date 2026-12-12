<?php

namespace App\Filament\Resources\VendorApplications\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class VendorApplicationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('reference'),
                TextEntry::make('applicant_type'),
                TextEntry::make('name'),
                TextEntry::make('company')
                    ->placeholder('-'),
                TextEntry::make('phone'),
                TextEntry::make('email')
                    ->label('Email address')
                    ->placeholder('-'),
                TextEntry::make('city'),
                TextEntry::make('state'),
                TextEntry::make('pan')
                    ->placeholder('-'),
                TextEntry::make('gstin')
                    ->placeholder('-'),
                TextEntry::make('vehicle_count')
                    ->numeric(),
                IconEntry::make('has_gps')
                    ->boolean(),
                TextEntry::make('status'),
                TextEntry::make('admin_notes')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('locale'),
                TextEntry::make('consent.id')
                    ->label('Consent')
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
