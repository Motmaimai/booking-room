<?php

namespace App\Filament\Resources\Bookings\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;

use Filament\Tables\Columns\TextColumn;

use Filament\Tables\Table;

class BookingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')

            ->columns([

                TextColumn::make('booking_code')
                    ->searchable()
                    ->copyable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('hotel.name')
                    ->label('Hotel')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('roomType.name')
                    ->label('Room Type')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('customer_name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('customer_phone')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('customer_email')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('check_in_date')
                    ->label('Check In')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('check_out_date')
                    ->label('Check Out')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('total_nights')
                    ->label('Nights')
                    ->badge(),

                TextColumn::make('adults')
                    ->badge()
                    ->sortable(),

                TextColumn::make('children')
                    ->badge()
                    ->sortable(),

                TextColumn::make('rooms')
                    ->badge()
                    ->sortable(),

                TextColumn::make('total_price')
                    ->money('VND')
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'gray' => 'pending',
                        'success' => 'confirmed',
                        'warning' => 'checked_in',
                        'info' => 'checked_out',
                        'danger' => 'cancelled',
                    ])
                    ->sortable(),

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
