<?php

namespace App\Filament\Resources\VehicleTypes\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class VehicleTypeInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('code'),
                TextEntry::make('category'),
                TextEntry::make('capacity_tonnes')
                    ->numeric(),
                TextEntry::make('body_length_ft')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('volume_cft')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('rate_per_km')
                    ->numeric(),
                TextEntry::make('min_charge')
                    ->numeric(),
                TextEntry::make('fleet_count')
                    ->numeric(),
                TextEntry::make('attached_count')
                    ->numeric(),
                IconEntry::make('is_reefer')
                    ->boolean(),
                IconEntry::make('is_ev')
                    ->boolean(),
                ImageEntry::make('image')
                    ->placeholder('-'),
                TextEntry::make('sort')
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
