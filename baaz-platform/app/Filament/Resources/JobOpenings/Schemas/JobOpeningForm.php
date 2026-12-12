<?php

namespace App\Filament\Resources\JobOpenings\Schemas;

use App\Filament\Support\Fields;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class JobOpeningForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Job')->columnSpanFull()->columns(3)->schema([
                TextInput::make('slug')->required()->unique(ignoreRecord: true),
                Select::make('category')->options(['driver' => 'Driver', 'warehouse' => 'Warehouse', 'operations' => 'Operations', 'corporate' => 'Corporate'])->required(),
                TextInput::make('department')->required(),
                TextInput::make('location')->required(),
                TextInput::make('salary_range'),
                Select::make('employment_type')->options(['full_time' => 'Full time', 'contract' => 'Contract'])->default('full_time'),
                TextInput::make('openings')->numeric()->default(1),
                DatePicker::make('posted_on')->default(now())->required(),
                Toggle::make('is_active')->label('Open')->default(true),
            ]),
            Fields::translated([
                'title' => ['text', 'Job title'],
                'summary' => ['textarea', 'Summary'],
                'benefits' => ['list', 'What you get'],
                'requirements' => ['list', 'What you need'],
                'responsibilities' => ['list', 'Your work'],
            ], 'Job text (write driver jobs in every language)'),
        ]);
    }
}
