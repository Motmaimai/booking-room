<?php

namespace App\Filament\Resources\Roles\Schemas;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;

use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\RepeatableEntry;

class RoleInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make('Role Information')
                    ->columns(2)
                    ->schema([

                        TextEntry::make('name')
                            ->size('lg')
                            ->weight('bold')
                            ->badge(),

                        TextEntry::make('guard_name')
                            ->label('Guard')
                            ->badge(),
                    ]),

                Section::make('Permissions')
                    ->schema([

                        RepeatableEntry::make('permissions')
                            ->schema([
                                TextEntry::make('name')
                                    ->badge()
                            ])
                            ->columns(3)
                            ->contained(false)
                    ]),

                Section::make('System')
                    ->columns(2)
                    ->schema([

                        TextEntry::make('created_at')
                            ->dateTime(),

                        TextEntry::make('updated_at')
                            ->since(),
                    ]),
            ]);
    }
}