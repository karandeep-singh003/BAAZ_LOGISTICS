<?php

namespace App\Filament\Resources\DataRequests;

use App\Filament\Resources\DataRequests\Pages\CreateDataRequest;
use App\Filament\Resources\DataRequests\Pages\EditDataRequest;
use App\Filament\Resources\DataRequests\Pages\ListDataRequests;
use App\Filament\Resources\DataRequests\Pages\ViewDataRequest;
use App\Filament\Resources\DataRequests\Schemas\DataRequestForm;
use App\Filament\Resources\DataRequests\Schemas\DataRequestInfolist;
use App\Filament\Resources\DataRequests\Tables\DataRequestsTable;
use App\Models\DataRequest;
use BackedEnum;
use App\Filament\Concerns\RoleGated;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class DataRequestResource extends Resource
{
    use RoleGated;

    protected static ?string $model = DataRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|\UnitEnum|null $navigationGroup = 'Privacy (DPDP)';

    protected static ?int $navigationSort = 1;

    protected static ?string $pluralModelLabel = 'Data rights requests';

    public static function form(Schema $schema): Schema
    {
        return DataRequestForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return DataRequestInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DataRequestsTable::configure($table);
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
            'index' => ListDataRequests::route('/'),
            'create' => CreateDataRequest::route('/create'),
            'view' => ViewDataRequest::route('/{record}'),
            'edit' => EditDataRequest::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $n = static::getModel()::whereNotIn('status', ['resolved', 'rejected'])->count();

        return $n ? (string) $n : null;
    }
}
