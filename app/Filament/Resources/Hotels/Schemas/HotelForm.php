<?php

namespace App\Filament\Resources\Hotels\Schemas;

use App\Models\User;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class HotelForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make('Basic Information')
                    ->schema([

                        Select::make('owner_id')
                            ->label('Hotel Owner')
                            ->relationship('owner', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, callable $set) {
                                $set('slug', Str::slug($state));
                            }),

                        TextInput::make('slug')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),

                        Textarea::make('description')
                            ->rows(5)
                            ->columnSpanFull(),

                    ])
                    ->columns(2),

                Section::make('Contact Information')
                    ->schema([

                        Grid::make(2)
                            ->schema([

                                TextInput::make('phone')
                                    ->tel()
                                    ->maxLength(20),

                                TextInput::make('email')
                                    ->email()
                                    ->maxLength(255),

                            ]),

                    ]),

                Section::make('Location')
                    ->schema([

                        Grid::make(2)
                            ->schema([

                                TextInput::make('country')
                                    ->maxLength(100),

                                TextInput::make('city')
                                    ->maxLength(100),

                                TextInput::make('district')
                                    ->maxLength(100),

                                TextInput::make('address')
                                    ->maxLength(255),

                            ]),

                        Grid::make(2)
                            ->schema([

                                TextInput::make('latitude')
                                    ->numeric()
                                    ->inputMode('decimal'),

                                TextInput::make('longitude')
                                    ->numeric()
                                    ->inputMode('decimal'),

                            ]),

                    ]),

                Section::make('Settings')
                    ->schema([

                        Select::make('star_rating')
                            ->options([
                                1 => '1 Star',
                                2 => '2 Stars',
                                3 => '3 Stars',
                                4 => '4 Stars',
                                5 => '5 Stars',
                            ])
                            ->native(false),

                        Toggle::make('is_active')
                            ->default(true)
                            ->required(),

                    ])
                    ->columns(2),

            ]);
    }
}
