<?php

namespace App\Filament\Support;

/**
 * For EditRecord pages of models using Spatie\Translatable: fill the form with every language
 * ({"en": .., "hi": ..}) instead of only the current one. Saving an array sets all translations.
 */
trait EditsTranslations
{
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();
        foreach ($record->translatable ?? [] as $attribute) {
            $data[$attribute] = $record->getTranslations($attribute);
        }

        return $data;
    }
}
