<?php

namespace App\Filament\Resources\Customers\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->required(),
                TextInput::make('company_name')
                    ->required(),
                TextInput::make('gstin'),
                Select::make('industry_id')
                    ->relationship('industry', 'title'),
                TextInput::make('contact_name')
                    ->required(),
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->required(),
                TextInput::make('phone')
                    ->tel()
                    ->required(),
                TextInput::make('billing_address')
                    ->required(),
                TextInput::make('city')
                    ->required(),
                TextInput::make('state')
                    ->required(),
                TextInput::make('pincode')
                    ->required(),
                TextInput::make('credit_days')
                    ->required()
                    ->numeric()
                    ->default(30),
                TextInput::make('credit_limit')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('account_manager'),
                TextInput::make('status')
                    ->required()
                    ->default('active'),
            ]);
    }
}
