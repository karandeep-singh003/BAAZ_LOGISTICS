<?php

namespace App\Filament\Resources\EsgMetrics;

use App\Filament\Resources\EsgMetrics\Pages\CreateEsgMetric;
use App\Filament\Resources\EsgMetrics\Pages\EditEsgMetric;
use App\Filament\Resources\EsgMetrics\Pages\ListEsgMetrics;
use App\Filament\Resources\EsgMetrics\Pages\ViewEsgMetric;
use App\Filament\Resources\EsgMetrics\Schemas\EsgMetricForm;
use App\Filament\Resources\EsgMetrics\Schemas\EsgMetricInfolist;
use App\Filament\Resources\EsgMetrics\Tables\EsgMetricsTable;
use App\Models\EsgMetric;
use BackedEnum;
use App\Filament\Concerns\RoleGated;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class EsgMetricResource extends Resource
{
    use RoleGated;

    protected static ?string $model = EsgMetric::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|\UnitEnum|null $navigationGroup = 'Website content';

    protected static ?int $navigationSort = 7;

    protected static ?string $pluralModelLabel = 'ESG metrics';

    public static function form(Schema $schema): Schema
    {
        return EsgMetricForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return EsgMetricInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EsgMetricsTable::configure($table);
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
            'index' => ListEsgMetrics::route('/'),
            'create' => CreateEsgMetric::route('/create'),
            'view' => ViewEsgMetric::route('/{record}'),
            'edit' => EditEsgMetric::route('/{record}/edit'),
        ];
    }
}
