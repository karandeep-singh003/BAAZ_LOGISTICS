<?php

namespace App\Filament\Resources\Consents;

use App\Filament\Resources\Consents\Pages\CreateConsent;
use App\Filament\Resources\Consents\Pages\EditConsent;
use App\Filament\Resources\Consents\Pages\ListConsents;
use App\Filament\Resources\Consents\Pages\ViewConsent;
use App\Filament\Resources\Consents\Schemas\ConsentForm;
use App\Filament\Resources\Consents\Schemas\ConsentInfolist;
use App\Filament\Resources\Consents\Tables\ConsentsTable;
use App\Models\Consent;
use BackedEnum;
use App\Filament\Concerns\RoleGated;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ConsentResource extends Resource
{
    use RoleGated;

    protected static ?string $model = Consent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHandRaised;

    protected static string|\UnitEnum|null $navigationGroup = 'Privacy (DPDP)';

    protected static ?int $navigationSort = 2;

    protected static ?string $pluralModelLabel = 'Consent records';

    public static function form(Schema $schema): Schema
    {
        return ConsentForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ConsentInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ConsentsTable::configure($table);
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
            'index' => ListConsents::route('/'),
            'create' => CreateConsent::route('/create'),
            'view' => ViewConsent::route('/{record}'),
            'edit' => EditConsent::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool
    {
        return false; // written by the system, read-only here
    }
}
