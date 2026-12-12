<?php

namespace App\Filament\Resources\CaseStudies\Schemas;

use App\Filament\Resources\Services\Schemas\ServiceForm;
use App\Filament\Support\Fields;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CaseStudyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Case')->columnSpanFull()->columns(3)->schema([
                TextInput::make('slug')->required()->unique(ignoreRecord: true),
                TextInput::make('client_alias')->required()->helperText('Anonymised: "Top-10 generics manufacturer"'),
                Select::make('image')->options(ServiceForm::images()),
                Select::make('industry_id')->relationship('industry', 'slug')->required(),
                Select::make('service_id')->relationship('service', 'slug')->required(),
                DatePicker::make('published_on'),
                TextInput::make('quote_by')->label('Quote attributed to')->columnSpan(2),
                Toggle::make('is_featured')->label('Feature on home page'),
                Toggle::make('is_active')->label('Published')->default(true),
            ]),
            Section::make('Results: the numbers')->columnSpanFull()->schema([
                Repeater::make('results')->schema([
                    TextInput::make('label')->required()->placeholder('Transit time'),
                    TextInput::make('before')->required()->placeholder('3 days'),
                    TextInput::make('after')->required()->placeholder('2 days'),
                    Select::make('better')->options(['lower' => 'Lower is better', 'higher' => 'Higher is better'])->default('lower'),
                ])->columns(4)->defaultItems(1)->reorderable(),
            ]),
            Fields::translated([
                'title' => ['text', 'Headline'],
                'summary' => ['textarea', 'Summary'],
                'challenge' => ['textarea', 'The challenge'],
                'solution' => ['textarea', 'What we did'],
                'quote' => ['textarea', 'Client quote'],
            ]),
        ]);
    }
}
