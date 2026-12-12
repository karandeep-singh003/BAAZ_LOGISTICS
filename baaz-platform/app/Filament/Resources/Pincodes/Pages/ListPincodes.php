<?php

namespace App\Filament\Resources\Pincodes\Pages;

use App\Filament\Resources\Pincodes\PincodeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPincodes extends ListRecords
{
    protected static string $resource = PincodeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
