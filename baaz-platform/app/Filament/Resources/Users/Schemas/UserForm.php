<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->required(),
            TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
            Select::make('role')->options(['admin' => 'Admin (everything)', 'staff' => 'Staff (operations & leads)', 'customer' => 'Customer (portal + API)'])->required()->live(),
            Select::make('customer_id')->relationship('customer', 'company_name')->searchable()->preload()
                ->visible(fn ($get) => $get('role') === 'customer')->required(fn ($get) => $get('role') === 'customer'),
            TextInput::make('phone')->tel(),
            Select::make('locale')->options(collect(config('baaz.locales'))->map(fn ($l) => $l['native'])->all())->default('en'),
            TextInput::make('password')->password()->revealable()
                ->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn ($state) => filled($state))
                ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                ->rule('min:10')
                ->helperText('Leave empty to keep the current password. Minimum 10 characters.'),
            Toggle::make('is_active')->default(true)->inline(false),
        ]);
    }
}
