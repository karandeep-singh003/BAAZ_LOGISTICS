<?php

namespace App\Filament\Resources\VehicleTypes\Schemas;

use App\Filament\Resources\Services\Schemas\ServiceForm;
use App\Filament\Support\Fields;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class VehicleTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Vehicle')->columnSpanFull()->columns(4)->schema([
                TextInput::make('code')->required()->unique(ignoreRecord: true),
                Select::make('category')->options(['ev' => 'Electric', 'lcv' => 'LCV', 'mcv' => 'MCV', 'hcv' => 'HCV', 'trailer' => 'Trailer', 'reefer' => 'Reefer'])->required(),
                TextInput::make('capacity_tonnes')->numeric()->suffix('t')->required(),
                TextInput::make('body_length_ft')->numeric()->suffix('ft'),
                TextInput::make('volume_cft')->numeric()->suffix('cft'),
                TextInput::make('fleet_count')->label('Own fleet')->numeric(),
                TextInput::make('attached_count')->label('Partner fleet')->numeric(),
                Select::make('image')->options(ServiceForm::images()),
                Toggle::make('is_reefer'),
                Toggle::make('is_ev'),
                Toggle::make('is_active')->default(true),
                TextInput::make('sort')->numeric()->default(0),
            ]),
            Section::make('FTL rate card (used by the instant quote)')->columns(2)->schema([
                TextInput::make('rate_per_km')->numeric()->prefix('₹')->suffix('/km')->required(),
                TextInput::make('min_charge')->numeric()->prefix('₹')->required(),
            ]),
            Fields::translated(['name' => ['text', 'Display name'], 'description' => ['textarea', 'Description']]),
        ]);
    }
}
