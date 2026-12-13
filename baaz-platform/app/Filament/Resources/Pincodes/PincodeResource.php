<?php

namespace App\Filament\Resources\Pincodes;

use App\Filament\Resources\Pincodes\Pages\CreatePincode;
use App\Filament\Resources\Pincodes\Pages\EditPincode;
use App\Filament\Resources\Pincodes\Pages\ListPincodes;
use App\Filament\Resources\Pincodes\Pages\ViewPincode;
use App\Filament\Resources\Pincodes\Schemas\PincodeForm;
use App\Filament\Resources\Pincodes\Schemas\PincodeInfolist;
use App\Filament\Resources\Pincodes\Tables\PincodesTable;
use App\Models\Pincode;
use BackedEnum;
use App\Filament\Concerns\RoleGated;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PincodeResource extends Resource
{
    use RoleGated;

    protected static ?string $model = Pincode::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHashtag;

    protected static string|\UnitEnum|null $navigationGroup = 'Network & fleet';

    protected static ?int $navigationSort = 2;

    protected static ?string $pluralModelLabel = 'Pincodes';

    public static function form(Schema $schema): Schema
    {
        return PincodeForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PincodeInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PincodesTable::configure($table);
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
            'index' => ListPincodes::route('/'),
            'create' => CreatePincode::route('/create'),
            'view' => ViewPincode::route('/{record}'),
            'edit' => EditPincode::route('/{record}/edit'),
        ];
    }
}
