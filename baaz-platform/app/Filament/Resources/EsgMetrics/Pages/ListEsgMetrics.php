<?php

namespace App\Filament\Resources\EsgMetrics\Pages;

use App\Filament\Resources\EsgMetrics\EsgMetricResource;
use Filament\Actions\CreateAction;
use App\Filament\Concerns\OpensRecordsInModal;
use Filament\Resources\Pages\ListRecords;

class ListEsgMetrics extends ListRecords
{
    use OpensRecordsInModal;

    protected static string $resource = EsgMetricResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
