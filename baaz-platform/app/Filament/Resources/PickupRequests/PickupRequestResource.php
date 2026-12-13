<?php

namespace App\Filament\Resources\PickupRequests;

use App\Filament\Resources\PickupRequests\Pages\CreatePickupRequest;
use App\Filament\Resources\PickupRequests\Pages\EditPickupRequest;
use App\Filament\Resources\PickupRequests\Pages\ListPickupRequests;
use App\Filament\Resources\PickupRequests\Pages\ViewPickupRequest;
use App\Filament\Resources\PickupRequests\Schemas\PickupRequestForm;
use App\Filament\Resources\PickupRequests\Schemas\PickupRequestInfolist;
use App\Filament\Resources\PickupRequests\Tables\PickupRequestsTable;
use App\Models\PickupRequest;
use BackedEnum;
use App\Filament\Concerns\RoleGated;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PickupRequestResource extends Resource
{
    use RoleGated;

    protected static ?string $model = PickupRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 3;

    protected static ?string $pluralModelLabel = 'Pickup requests';

    public static function form(Schema $schema): Schema
    {
        return PickupRequestForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PickupRequestInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PickupRequestsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPickupRequests::route('/'),
            'create' => CreatePickupRequest::route('/create'),
            'view' => ViewPickupRequest::route('/{record}'),
            'edit' => EditPickupRequest::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $n = static::getModel()::where('status', 'requested')->count();

        return $n ? (string) $n : null;
    }
}
