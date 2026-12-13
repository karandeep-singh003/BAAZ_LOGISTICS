<?php

namespace App\Filament\Resources\DataRequests\Pages;

use App\Filament\Resources\DataRequests\DataRequestResource;
use Filament\Actions\CreateAction;
use App\Filament\Concerns\OpensRecordsInModal;
use Filament\Resources\Pages\ListRecords;

class ListDataRequests extends ListRecords
{
    use OpensRecordsInModal;

    protected static string $resource = DataRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
