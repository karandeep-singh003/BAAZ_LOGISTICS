<?php

namespace App\Filament\Resources\Leaders\Pages;

use App\Filament\Resources\Leaders\LeaderResource;
use Filament\Actions\CreateAction;
use App\Filament\Concerns\OpensRecordsInModal;
use Filament\Resources\Pages\ListRecords;

class ListLeaders extends ListRecords
{
    use OpensRecordsInModal;

    protected static string $resource = LeaderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
