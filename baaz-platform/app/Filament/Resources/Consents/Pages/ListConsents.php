<?php

namespace App\Filament\Resources\Consents\Pages;

use App\Filament\Resources\Consents\ConsentResource;
use Filament\Actions\CreateAction;
use App\Filament\Concerns\OpensRecordsInModal;
use Filament\Resources\Pages\ListRecords;

class ListConsents extends ListRecords
{
    use OpensRecordsInModal;

    protected static string $resource = ConsentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
