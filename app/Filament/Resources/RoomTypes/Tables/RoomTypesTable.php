<?php

namespace App\Filament\Resources\RoomTypes\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;

use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;

use Filament\Tables\Table;

class RoomTypesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')

            ->columns([

                TextColumn::make('hotel.name')
                    ->label('Hotel')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('max_adults')
                    ->badge()
                    ->label('Adults')
                    ->sortable(),

                TextColumn::make('max_children')
                    ->badge()
                    ->label('Children')
                    ->sortable(),

                TextColumn::make('bedrooms')
                    ->badge()
                    ->sortable(),

                TextColumn::make('beds')
                    ->badge()
                    ->sortable(),

                TextColumn::make('bathrooms')
                    ->badge()
                    ->sortable(),

                TextColumn::make('base_price')
                    ->money('VND')
                    ->sortable(),

                TextColumn::make('quantity')
                    ->label('Rooms')
                    ->badge()
                    ->sortable(),

                TextColumn::make('room_size')
                    ->suffix(' m²')
                    ->numeric(decimalPlaces: 1)
                    ->sortable()
                    ->toggleable(),

                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),

                TextColumn::make('created_at')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('updated_at')
                    ->dateTime('d/m/Y H:i')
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
