<?php

namespace App\Filament\Resources\Services\Schemas;

use App\Filament\Support\Fields;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ServiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Basics')->columnSpanFull()->columns(3)->schema([
                TextInput::make('slug')->required()->unique(ignoreRecord: true)->helperText('URL: /services/{slug}'),
                TextInput::make('code')->required()->unique(ignoreRecord: true)->helperText('Internal code, e.g. ftl'),
                TextInput::make('icon')->helperText('Bootstrap icon name, e.g. truck-front'),
                Select::make('image')->options(self::images())->searchable()->helperText('Photo from public/images/site'),
                TextInput::make('sort')->numeric()->default(0),
                Toggle::make('is_active')->label('Published')->default(true)->inline(false),
            ]),
            Fields::translated([
                'title' => ['text', 'Title'],
                'tagline' => ['text', 'Tagline'],
                'summary' => ['textarea', 'Summary (cards, meta)'],
                'body' => ['rich', 'Page body'],
                'features' => ['pairs', 'Features'],
                'stats' => ['stats', 'Headline numbers'],
                'faqs' => ['qa', 'FAQs'],
                'meta_title' => ['text', 'SEO title'],
                'meta_description' => ['textarea', 'SEO description'],
            ]),
        ]);
    }

    public static function images(): array
    {
        return collect(glob(public_path('images/site/*-640.webp')))
            ->mapWithKeys(fn ($p) => [$n = str_replace('-640.webp', '', basename($p)) => $n])->all();
    }
}
