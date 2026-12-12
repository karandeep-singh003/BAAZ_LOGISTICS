<?php

namespace App\Filament\Resources\Pincodes\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class PincodeInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('pincode'),
                TextEntry::make('locality')
                    ->placeholder('-'),
                TextEntry::make('city'),
                TextEntry::make('state'),
                TextEntry::make('region'),
                TextEntry::make('tier'),
                TextEntry::make('lat')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('lng')
                    ->numeric()
                    ->placeholder('-'),
                IconEntry::make('serviceable')
                    ->boolean(),
                IconEntry::make('is_oda')
                    ->boolean(),
                IconEntry::make('cod_available')
                    ->boolean(),
                TextEntry::make('branch.name')
                    ->label('Branch')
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
