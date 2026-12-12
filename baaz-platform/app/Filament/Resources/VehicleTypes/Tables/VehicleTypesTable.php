<?php

namespace App\Filament\Resources\VehicleTypes\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VehicleTypesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->searchable(),
                TextColumn::make('category')
                    ->searchable(),
                TextColumn::make('capacity_tonnes')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('body_length_ft')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('volume_cft')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('rate_per_km')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('min_charge')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('fleet_count')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('attached_count')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_reefer')
                    ->boolean(),
                IconColumn::make('is_ev')
                    ->boolean(),
                ImageColumn::make('image'),
                TextColumn::make('sort')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
