<?php

namespace App\Filament\Resources\VendorApplications;

use App\Filament\Resources\VendorApplications\Pages\CreateVendorApplication;
use App\Filament\Resources\VendorApplications\Pages\EditVendorApplication;
use App\Filament\Resources\VendorApplications\Pages\ListVendorApplications;
use App\Filament\Resources\VendorApplications\Pages\ViewVendorApplication;
use App\Filament\Resources\VendorApplications\Schemas\VendorApplicationForm;
use App\Filament\Resources\VendorApplications\Schemas\VendorApplicationInfolist;
use App\Filament\Resources\VendorApplications\Tables\VendorApplicationsTable;
use App\Models\VendorApplication;
use BackedEnum;
use App\Filament\Concerns\RoleGated;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class VendorApplicationResource extends Resource
{
    use RoleGated;

    protected static ?string $model = VendorApplication::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|\UnitEnum|null $navigationGroup = 'People';

    protected static ?int $navigationSort = 3;

    protected static ?string $pluralModelLabel = 'Fleet partner applications';

    public static function form(Schema $schema): Schema
    {
        return VendorApplicationForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return VendorApplicationInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return VendorApplicationsTable::configure($table);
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
            'index' => ListVendorApplications::route('/'),
            'create' => CreateVendorApplication::route('/create'),
            'view' => ViewVendorApplication::route('/{record}'),
            'edit' => EditVendorApplication::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $n = static::getModel()::where('status', 'submitted')->count();

        return $n ? (string) $n : null;
    }
}
