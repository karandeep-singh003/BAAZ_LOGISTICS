<?php

namespace App\Filament\Resources\Pincodes\Pages;

use App\Filament\Resources\Pincodes\PincodeResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewPincode extends ViewRecord
{
    protected static string $resource = PincodeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
