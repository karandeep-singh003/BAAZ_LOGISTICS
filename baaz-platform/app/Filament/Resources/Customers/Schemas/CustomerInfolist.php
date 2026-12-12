<?php

namespace App\Filament\Resources\Customers\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class CustomerInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('code'),
                TextEntry::make('company_name'),
                TextEntry::make('gstin')
                    ->placeholder('-'),
                TextEntry::make('industry.title')
                    ->label('Industry')
                    ->placeholder('-'),
                TextEntry::make('contact_name'),
                TextEntry::make('email')
                    ->label('Email address'),
                TextEntry::make('phone'),
                TextEntry::make('billing_address'),
                TextEntry::make('city'),
                TextEntry::make('state'),
                TextEntry::make('pincode'),
                TextEntry::make('credit_days')
                    ->numeric(),
                TextEntry::make('credit_limit')
                    ->numeric(),
                TextEntry::make('account_manager')
                    ->placeholder('-'),
                TextEntry::make('status'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
