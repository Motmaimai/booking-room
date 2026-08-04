<?php

namespace App\Filament\Resources\Hotels\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;

use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class HotelInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make('Basic Information')
                    ->schema([

                        TextEntry::make('owner.name')
                            ->label('Hotel Owner'),

                        TextEntry::make('name'),

                        TextEntry::make('slug')
                            ->copyable(),

                        TextEntry::make('description')
                            ->placeholder('-')
                            ->columnSpanFull(),

                    ])
                    ->columns(2),

                Section::make('Contact Information')
                    ->schema([

                        Grid::make(2)
                            ->schema([

                                TextEntry::make('phone')
                                    ->placeholder('-'),

                                TextEntry::make('email')
                                    ->label('Email Address')
                                    ->placeholder('-'),

                            ]),

                    ]),

                Section::make('Location')
                    ->schema([

                        Grid::make(2)
                            ->schema([

                                TextEntry::make('country')
                                    ->placeholder('-'),

                                TextEntry::make('province.name')
                                    ->label('Thành phố')
                                    ->badge()
                                    ->color('info'),

                                TextEntry::make('district')
                                    ->placeholder('-'),

                                TextEntry::make('address')
                                    ->placeholder('-'),

                            ]),

                        Grid::make(2)
                            ->schema([

                                TextEntry::make('latitude')
                                    ->numeric(decimalPlaces: 7)
                                    ->placeholder('-'),

                                TextEntry::make('longitude')
                                    ->numeric(decimalPlaces: 7)
                                    ->placeholder('-'),

                            ]),

                    ]),

                Section::make('Settings')
                    ->schema([

                        TextEntry::make('star_rating')
                            ->badge()
                            ->formatStateUsing(fn ($state) => $state
                                ? "{$state} ★"
                                : '-'
                            ),

                        IconEntry::make('is_active')
                            ->boolean()
                            ->label('Active'),

                    ])
                    ->columns(2),

                Section::make('System Information')
                    ->schema([

                        TextEntry::make('created_at')
                            ->dateTime('d/m/Y H:i'),

                        TextEntry::make('updated_at')
                            ->dateTime('d/m/Y H:i'),

                    ])
                    ->columns(2),

            ]);
    }
}
