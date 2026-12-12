<?php

namespace App\Filament\Resources\Industries\Schemas;

use App\Filament\Resources\Services\Schemas\ServiceForm;
use App\Filament\Support\Fields;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class IndustryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Basics')->columnSpanFull()->columns(3)->schema([
                TextInput::make('slug')->required()->unique(ignoreRecord: true),
                TextInput::make('icon')->helperText('Bootstrap icon name'),
                Select::make('image')->options(ServiceForm::images())->searchable(),
                TagsInput::make('compliance')->label('Standards (badges)')->columnSpan(2),
                TextInput::make('sort')->numeric()->default(0),
                Toggle::make('is_active')->label('Published')->default(true),
            ]),
            Fields::translated([
                'title' => ['text', 'Title'],
                'tagline' => ['text', 'Tagline (page headline)'],
                'summary' => ['textarea', 'Summary'],
                'body' => ['rich', 'Introduction'],
                'challenges' => ['pairs', 'Client challenges'],
                'solutions' => ['pairs', 'How BAAZ solves them'],
                'stats' => ['stats', 'Headline numbers'],
                'meta_title' => ['text', 'SEO title'],
                'meta_description' => ['textarea', 'SEO description'],
            ]),
        ]);
    }
}
