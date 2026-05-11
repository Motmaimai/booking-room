<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;

use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\IconEntry;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make('User Information')
                    ->columns(2)
                    ->schema([

                        TextEntry::make('name')
                            ->size('lg')
                            ->weight('bold'),

                        TextEntry::make('email')
                            ->copyable()
                            ->icon('heroicon-o-envelope'),
                    ]),

                Section::make('Email Verification')
                    ->columns(2)
                    ->schema([

                        IconEntry::make('email_verified_at')
                            ->label('Email Verified')
                            ->boolean(fn ($state) => $state !== null),

                        TextEntry::make('email_verified_at')
                            ->label('Verified At')
                            ->dateTime()
                            ->placeholder('Not verified'),
                    ]),

                Section::make('Security')
                    ->schema([

                        TextEntry::make('password')
                            ->label('Password')
                            ->state('********')
                            ->badge()
                            ->color('gray'),
                    ]),

                Section::make('System')
                    ->columns(2)
                    ->schema([

                        TextEntry::make('created_at')
                            ->label('Created')
                            ->dateTime(),

                        TextEntry::make('updated_at')
                            ->label('Updated')
                            ->since(),
                    ]),
            ]);
    }
}