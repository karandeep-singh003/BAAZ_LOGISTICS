<?php

namespace App\Filament\Resources\Leaders;

use App\Filament\Resources\Leaders\Pages\CreateLeader;
use App\Filament\Resources\Leaders\Pages\EditLeader;
use App\Filament\Resources\Leaders\Pages\ListLeaders;
use App\Filament\Resources\Leaders\Pages\ViewLeader;
use App\Filament\Resources\Leaders\Schemas\LeaderForm;
use App\Filament\Resources\Leaders\Schemas\LeaderInfolist;
use App\Filament\Resources\Leaders\Tables\LeadersTable;
use App\Models\Leader;
use BackedEnum;
use App\Filament\Concerns\RoleGated;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class LeaderResource extends Resource
{
    use RoleGated;

    protected static ?string $model = Leader::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|\UnitEnum|null $navigationGroup = 'Website content';

    protected static ?int $navigationSort = 5;

    protected static ?string $pluralModelLabel = 'Leadership';

    public static function form(Schema $schema): Schema
    {
        return LeaderForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return LeaderInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LeadersTable::configure($table);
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
            'index' => ListLeaders::route('/'),
            'create' => CreateLeader::route('/create'),
            'view' => ViewLeader::route('/{record}'),
            'edit' => EditLeader::route('/{record}/edit'),
        ];
    }
}
