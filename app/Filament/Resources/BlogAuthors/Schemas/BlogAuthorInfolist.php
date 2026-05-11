<?php

namespace App\Filament\Resources\BlogAuthors\Schemas;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ImageEntry;

class BlogAuthorInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make('Author Profile')
                    ->columns(3)
                    ->schema([

                        ImageEntry::make('photo')
                            ->label('Photo')
                            ->circular()
                            ->defaultImageUrl('/images/avatar-placeholder.png'),

                        TextEntry::make('name')
                            ->weight('bold')
                            ->size('lg'),

                        TextEntry::make('email')
                            ->copyable(),
                    ]),

                Section::make('Biography')
                    ->schema([
                        TextEntry::make('bio')
                            ->prose()
                            ->placeholder('No biography provided')
                            ->columnSpanFull(),
                    ]),

                Section::make('Social Links')
                    ->columns(2)
                    ->schema([

                        TextEntry::make('github_handle')
                            ->label('GitHub')
                            ->url(fn ($state) => $state ? "https://github.com/{$state}" : null)
                            ->openUrlInNewTab(),

                        TextEntry::make('twitter_handle')
                            ->label('Twitter / X')
                            ->url(fn ($state) => $state ? "https://twitter.com/{$state}" : null)
                            ->openUrlInNewTab(),
                    ]),

                Section::make('Meta')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Created')
                            ->dateTime('d/m/Y H:i'),

                        TextEntry::make('updated_at')
                            ->label('Last Updated')
                            ->since(),
                    ]),
            ]);
    }
}