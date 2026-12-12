<?php

namespace App\Filament\Resources\Branches\Schemas;

use App\Filament\Support\Fields;
use App\Models\Service;
use App\Support\IndiaPostal;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BranchForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Location')->columnSpanFull()->columns(3)->schema([
                TextInput::make('name')->required(),
                TextInput::make('slug')->required()->unique(ignoreRecord: true)->helperText('URL: /branches/{slug}'),
                Select::make('type')->options(['hq' => 'Head office', 'hub' => 'Hub', 'branch' => 'Branch'])->required(),
                TextInput::make('city')->required(),
                Select::make('state')->options(array_combine(array_keys(IndiaPostal::STATES), array_keys(IndiaPostal::STATES)))->searchable()->required(),
                Select::make('region')->options(['north' => 'North', 'west' => 'West', 'south' => 'South', 'east' => 'East', 'central' => 'Central', 'northeast' => 'North-East'])->required(),
                TextInput::make('address')->required()->columnSpan(2),
                TextInput::make('pincode')->required()->length(6),
                TextInput::make('lat')->numeric()->required()->helperText('Google Maps → right-click → copy coordinates'),
                TextInput::make('lng')->numeric()->required(),
                TextInput::make('area_sqft')->numeric(),
            ]),
            Section::make('Contact')->columnSpanFull()->columns(3)->schema([
                TextInput::make('phone')->required(),
                TextInput::make('email')->email(),
                TextInput::make('whatsapp'),
                TextInput::make('manager_name'),
                TextInput::make('hours'),
                TextInput::make('pincodes_served')->numeric(),
                CheckboxList::make('services')->options(fn () => Service::pluck('slug', 'code')->all())->columns(4)->columnSpanFull(),
                Toggle::make('is_active')->label('Published')->default(true),
            ]),
            Fields::translated(['intro' => ['textarea', 'Intro on the branch page']]),
        ]);
    }
}
