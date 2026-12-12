<?php

namespace App\Filament\Resources\Branches\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class BranchInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('slug'),
                TextEntry::make('city'),
                TextEntry::make('state'),
                TextEntry::make('region'),
                TextEntry::make('type'),
                TextEntry::make('name'),
                TextEntry::make('address'),
                TextEntry::make('pincode'),
                TextEntry::make('phone'),
                TextEntry::make('email')
                    ->label('Email address')
                    ->placeholder('-'),
                TextEntry::make('whatsapp')
                    ->placeholder('-'),
                TextEntry::make('lat')
                    ->numeric(),
                TextEntry::make('lng')
                    ->numeric(),
                TextEntry::make('hours'),
                TextEntry::make('manager_name')
                    ->placeholder('-'),
                TextEntry::make('area_sqft')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('pincodes_served')
                    ->numeric(),
                IconEntry::make('is_active')
                    ->boolean(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
