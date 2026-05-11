<?php

namespace App\Filament\Resources\RoomTypes\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;

use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RoomTypeInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make('Basic Information')
                    ->schema([

                        TextEntry::make('hotel.name')
                            ->label('Hotel'),

                        TextEntry::make('name'),

                        TextEntry::make('description')
                            ->placeholder('-')
                            ->columnSpanFull(),

                    ])
                    ->columns(2),

                Section::make('Capacity')
                    ->schema([

                        Grid::make(2)
                            ->schema([

                                TextEntry::make('max_adults')
                                    ->badge()
                                    ->label('Adults'),

                                TextEntry::make('max_children')
                                    ->badge()
                                    ->label('Children'),

                            ]),

                    ]),

                Section::make('Room Details')
                    ->schema([

                        Grid::make(3)
                            ->schema([

                                TextEntry::make('bedrooms')
                                    ->badge(),

                                TextEntry::make('beds')
                                    ->badge(),

                                TextEntry::make('bathrooms')
                                    ->badge(),

                            ]),

                        Grid::make(2)
                            ->schema([

                                TextEntry::make('quantity')
                                    ->label('Available Rooms')
                                    ->badge(),

                                TextEntry::make('room_size')
                                    ->numeric(decimalPlaces: 1)
                                    ->suffix(' m²')
                                    ->placeholder('-'),

                            ]),

                    ]),

                Section::make('Pricing & Status')
                    ->schema([

                        Grid::make(2)
                            ->schema([

                                TextEntry::make('base_price')
                                    ->money('USD'),

                                IconEntry::make('is_active')
                                    ->label('Active')
                                    ->boolean(),

                            ]),

                    ]),

                Section::make('System Information')
                    ->schema([

                        Grid::make(2)
                            ->schema([

                                TextEntry::make('created_at')
                                    ->dateTime('d/m/Y H:i')
                                    ->placeholder('-'),

                                TextEntry::make('updated_at')
                                    ->dateTime('d/m/Y H:i')
                                    ->placeholder('-'),

                            ]),

                    ]),

            ]);
    }
}
