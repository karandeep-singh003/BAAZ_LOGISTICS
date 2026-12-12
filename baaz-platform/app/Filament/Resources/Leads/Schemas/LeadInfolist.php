<?php

namespace App\Filament\Resources\Leads\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class LeadInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('reference'),
                TextEntry::make('type'),
                TextEntry::make('name'),
                TextEntry::make('company')
                    ->placeholder('-'),
                TextEntry::make('designation')
                    ->placeholder('-'),
                TextEntry::make('email')
                    ->label('Email address')
                    ->placeholder('-'),
                TextEntry::make('phone'),
                TextEntry::make('industry')
                    ->placeholder('-'),
                TextEntry::make('service_code')
                    ->placeholder('-'),
                TextEntry::make('origin')
                    ->placeholder('-'),
                TextEntry::make('destination')
                    ->placeholder('-'),
                TextEntry::make('load_type')
                    ->placeholder('-'),
                TextEntry::make('weight_per_shipment')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('monthly_volume')
                    ->placeholder('-'),
                TextEntry::make('frequency')
                    ->placeholder('-'),
                TextEntry::make('timeline')
                    ->placeholder('-'),
                IconEntry::make('needs_temperature_control')
                    ->boolean(),
                IconEntry::make('needs_insurance')
                    ->boolean(),
                TextEntry::make('message')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('score')
                    ->numeric(),
                TextEntry::make('grade'),
                TextEntry::make('status'),
                TextEntry::make('assigned_to')
                    ->placeholder('-'),
                TextEntry::make('source_page')
                    ->placeholder('-'),
                TextEntry::make('utm_source')
                    ->placeholder('-'),
                TextEntry::make('utm_medium')
                    ->placeholder('-'),
                TextEntry::make('utm_campaign')
                    ->placeholder('-'),
                TextEntry::make('utm_term')
                    ->placeholder('-'),
                TextEntry::make('utm_content')
                    ->placeholder('-'),
                TextEntry::make('landing_page')
                    ->placeholder('-'),
                TextEntry::make('referrer')
                    ->placeholder('-'),
                TextEntry::make('locale'),
                TextEntry::make('consent.id')
                    ->label('Consent')
                    ->placeholder('-'),
                TextEntry::make('crm_synced_at')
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
