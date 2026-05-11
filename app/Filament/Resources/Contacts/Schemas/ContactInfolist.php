<?php

namespace App\Filament\Resources\Contacts\Schemas;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\IconEntry;

class ContactInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                
                Section::make('Contact Information')
                    ->icon('heroicon-o-user')
                    ->schema([
                        TextEntry::make('gender')
                            ->badge()
                            ->label('Gender')
                            ->formatStateUsing(fn ($state) => match ($state) {
                                '1' => 'Mr',
                                '2' => 'Ms',
                                default => $state,
                            }),

                        TextEntry::make('full_name')
                            ->label('Full Name')
                            ->weight('bold'),

                        TextEntry::make('email')
                            ->copyable()
                            ->icon('heroicon-o-envelope'),

                        TextEntry::make('phone')
                            ->copyable()
                            ->icon('heroicon-o-phone'),
                    ])->columns(4),

                Section::make('Location')
                    ->icon('heroicon-o-map-pin')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('country')
                            ->label('Country')
                            ->formatStateUsing(fn ($state) => config('countries')[$state] ?? $state),
                        TextEntry::make('city'),
                    ]),

                Section::make('Social')
                    ->icon('heroicon-o-globe-alt')
                    ->schema([
                        TextEntry::make('social_media')
                            ->label('Social Media')
                            ->url(fn ($state) => $state)
                            ->openUrlInNewTab(),
                    ]),

                Section::make('Message')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->schema([
                        TextEntry::make('subject')
                            ->weight('bold'),

                        TextEntry::make('special_requests')
                            ->label('Message')
                            ->markdown()
                            ->columnSpanFull(),
                    ]),

                Section::make('Status')
                    ->icon('heroicon-o-eye')
                    ->schema([
                        IconEntry::make('is_read')
                            ->label('Read')
                            ->boolean(),

                        TextEntry::make('created_at')
                            ->label('Submitted At')
                            ->dateTime('d/m/Y H:i'),
                    ])->columns(2),
            ])->columns(1);
    }
}