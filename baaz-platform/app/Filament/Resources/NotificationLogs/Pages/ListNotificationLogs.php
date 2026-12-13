<?php

namespace App\Filament\Resources\NotificationLogs\Pages;

use App\Filament\Resources\NotificationLogs\NotificationLogResource;
use Filament\Actions\CreateAction;
use App\Filament\Concerns\OpensRecordsInModal;
use Filament\Resources\Pages\ListRecords;

class ListNotificationLogs extends ListRecords
{
    use OpensRecordsInModal;

    protected static string $resource = NotificationLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
