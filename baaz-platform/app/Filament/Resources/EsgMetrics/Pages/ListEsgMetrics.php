<?php

namespace App\Filament\Resources\EsgMetrics\Pages;

use App\Filament\Resources\EsgMetrics\EsgMetricResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEsgMetrics extends ListRecords
{
    protected static string $resource = EsgMetricResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
