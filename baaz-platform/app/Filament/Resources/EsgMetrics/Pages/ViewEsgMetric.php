<?php

namespace App\Filament\Resources\EsgMetrics\Pages;

use App\Filament\Resources\EsgMetrics\EsgMetricResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewEsgMetric extends ViewRecord
{
    protected static string $resource = EsgMetricResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
