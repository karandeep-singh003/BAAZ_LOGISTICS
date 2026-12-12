<?php

namespace App\Filament\Support;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

/**
 * Multilingual CMS fields: one tab per language (English required, others optional;
 * an empty translation falls back to English on the website).
 */
class Fields
{
    /**
     * @param  array<string, array{0:string, 1?:string}>  $fields  name => [type, label]; type: text|textarea|rich|list|pairs|qa
     */
    public static function translated(array $fields, string $tabsLabel = 'Content'): Tabs
    {
        $tabs = [];
        foreach (config('baaz.locales') as $code => $locale) {
            $components = [];
            foreach ($fields as $name => [$type, $label]) {
                $components[] = self::field($name, $code, $type, $label);
            }
            $tabs[] = Tab::make($locale['native'])->schema($components);
        }

        return Tabs::make($tabsLabel)->tabs($tabs)->columnSpanFull();
    }

    private static function field(string $name, string $locale, string $type, string $label)
    {
        $path = "$name.$locale";
        $required = $locale === 'en' && in_array($name, ['title', 'name', 'designation', 'label'], true);

        return match ($type) {
            'textarea' => Textarea::make($path)->label($label)->rows(3),
            'rich' => RichEditor::make($path)->label($label)->toolbarButtons(['bold', 'italic', 'link', 'h2', 'h3', 'bulletList', 'orderedList', 'undo', 'redo']),
            'list' => Repeater::make($path)->label($label)->simple(TextInput::make('value'))->defaultItems(0)->reorderable()
                ->formatStateUsing(fn ($state) => collect($state ?? [])->map(fn ($v) => is_array($v) ? $v : ['value' => $v])->all())
                ->dehydrateStateUsing(fn ($state) => collect($state ?? [])->map(fn ($v) => is_array($v) ? ($v['value'] ?? '') : $v)->filter()->values()->all()),
            'pairs' => Repeater::make($path)->label($label)->schema([
                TextInput::make('title')->required(),
                Textarea::make('text')->rows(2),
            ])->columns(2)->defaultItems(0)->reorderable()->collapsible(),
            'stats' => Repeater::make($path)->label($label)->schema([
                TextInput::make('value')->required()->placeholder('96.4%'),
                TextInput::make('label')->required()->placeholder('on-time delivery'),
            ])->columns(2)->defaultItems(0)->maxItems(4)->reorderable(),
            'qa' => Repeater::make($path)->label($label)->schema([
                TextInput::make('q')->label('Question')->required(),
                Textarea::make('a')->label('Answer')->rows(2)->required(),
            ])->defaultItems(0)->reorderable()->collapsible(),
            default => TextInput::make($path)->label($label)->required($required)->maxLength(255),
        };
    }
}
