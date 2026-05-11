<?php

namespace App\Filament\Resources\RoomTypes\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RoomTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make('Basic Information')
                    ->schema([

                        Select::make('hotel_id')
                            ->relationship('hotel', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),

                        Textarea::make('description')
                            ->rows(5)
                            ->columnSpanFull(),

                    ])
                    ->columns(2),

                Section::make('Capacity')
                    ->schema([

                        Grid::make(2)
                            ->schema([

                                TextInput::make('max_adults')
                                    ->numeric()
                                    ->default(2)
                                    ->required()
                                    ->minValue(1),

                                TextInput::make('max_children')
                                    ->numeric()
                                    ->default(0)
                                    ->required()
                                    ->minValue(0),

                            ]),

                    ]),

                Section::make('Room Details')
                    ->schema([

                        Grid::make(3)
                            ->schema([

                                TextInput::make('bedrooms')
                                    ->numeric()
                                    ->default(1)
                                    ->required()
                                    ->minValue(1),

                                TextInput::make('beds')
                                    ->numeric()
                                    ->default(1)
                                    ->required()
                                    ->minValue(1),

                                TextInput::make('bathrooms')
                                    ->numeric()
                                    ->default(1)
                                    ->required()
                                    ->minValue(1),

                            ]),

                        Grid::make(2)
                            ->schema([

                                TextInput::make('quantity')
                                    ->label('Available Rooms')
                                    ->numeric()
                                    ->default(1)
                                    ->required()
                                    ->minValue(1),

                                TextInput::make('room_size')
                                    ->numeric()
                                    ->suffix('m²')
                                    ->inputMode('decimal'),

                            ]),

                    ]),

                Section::make('Pricing & Status')
                    ->schema([

                        Grid::make(2)
                            ->schema([

                                TextInput::make('base_price')
                                    ->numeric()
                                    ->required()
                                    ->prefix('VND')
                                    ->minValue(0)
                                    ->inputMode('decimal'),

                                Toggle::make('is_active')
                                    ->default(true)
                                    ->required(),

                            ]),

                    ]),

            ]);
    }
}
