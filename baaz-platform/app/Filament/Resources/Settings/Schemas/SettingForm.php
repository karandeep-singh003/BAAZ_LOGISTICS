<?php

namespace App\Filament\Resources\Settings\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

/**
 * Site numbers and switches, stored as JSON.
 *   stat_* keys:      {"value": "19,000+", "label": "pincodes served"}
 *   announcement:     {"en": "...", "hi": "..."}
 *   hero_captions:    [{"from": 0, "to": 0.07, "kicker": "...", "title": "...", "body": "..."}, ...]
 */
class SettingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('key')->required()->unique(ignoreRecord: true)->disabledOn('edit'),
            Select::make('group')->options(['numbers' => 'Headline numbers', 'site' => 'Site'])->default('site'),
            Textarea::make('value')->label('Value (JSON)')->rows(14)->columnSpanFull()
                ->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $state)
                ->dehydrateStateUsing(fn ($state) => is_string($state) ? json_decode($state, true) : $state)
                ->rule('json')
                ->helperText('Numbers: {"value": "19,000+", "label": "pincodes served"}. Changes show on the website within 10 minutes.'),
        ]);
    }
}
