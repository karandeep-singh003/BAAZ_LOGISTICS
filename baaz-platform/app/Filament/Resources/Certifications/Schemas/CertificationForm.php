<?php

namespace App\Filament\Resources\Certifications\Schemas;

use App\Filament\Support\Fields;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CertificationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columnSpanFull()->columns(3)->schema([
                TextInput::make('name')->required(),
                TextInput::make('issuer'),
                TextInput::make('certificate_no'),
                DatePicker::make('valid_until'),
                Select::make('category')->options(['quality' => 'Quality / environment / safety', 'security' => 'Information security', 'compliance' => 'Customs & pharma', 'technology' => 'Technology', 'insurance' => 'Insurance'])->required(),
                TextInput::make('icon')->helperText('Bootstrap icon name'),
                TextInput::make('sort')->numeric()->default(0),
                Toggle::make('is_active')->default(true),
            ]),
            Fields::translated(['description' => ['textarea', 'Description']]),
        ]);
    }
}
