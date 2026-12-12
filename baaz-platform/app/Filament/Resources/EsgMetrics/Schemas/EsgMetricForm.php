<?php

namespace App\Filament\Resources\EsgMetrics\Schemas;

use App\Filament\Support\Fields;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EsgMetricForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columnSpanFull()->columns(3)->schema([
                TextInput::make('key')->required()->unique(ignoreRecord: true),
                TextInput::make('value')->required(),
                TextInput::make('unit'),
                TextInput::make('icon'),
                TextInput::make('sort')->numeric()->default(0),
            ]),
            Fields::translated(['label' => ['text', 'Label'], 'note' => ['textarea', 'Note']]),
        ]);
    }
}
