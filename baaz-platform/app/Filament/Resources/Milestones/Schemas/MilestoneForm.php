<?php

namespace App\Filament\Resources\Milestones\Schemas;

use App\Filament\Support\Fields;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MilestoneForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columnSpanFull()->columns(2)->schema([
                TextInput::make('year')->numeric()->required()->minValue(1950)->maxValue(2100),
                TextInput::make('sort')->numeric()->default(0),
            ]),
            Fields::translated(['title' => ['text', 'Title'], 'text' => ['textarea', 'Text']]),
        ]);
    }
}
