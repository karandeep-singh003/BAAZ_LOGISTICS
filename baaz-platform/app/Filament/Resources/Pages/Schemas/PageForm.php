<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Filament\Support\Fields;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columnSpanFull()->columns(3)->schema([
                TextInput::make('slug')->required()->unique(ignoreRecord: true),
                TextInput::make('version')->helperText('Bump when the privacy notice changes: new consents record the new version.'),
                DatePicker::make('effective_from'),
            ]),
            Fields::translated(['title' => ['text', 'Title'], 'body' => ['rich', 'Body'], 'meta_description' => ['textarea', 'SEO description']]),
        ]);
    }
}
