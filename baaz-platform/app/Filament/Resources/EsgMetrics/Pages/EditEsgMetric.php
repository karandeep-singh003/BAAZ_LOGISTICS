<?php

namespace App\Filament\Resources\EsgMetrics\Pages;

use App\Filament\Resources\EsgMetrics\EsgMetricResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditEsgMetric extends EditRecord
{
    use \App\Filament\Support\EditsTranslations;

    protected static string $resource = EsgMetricResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
