<?php

namespace App\Filament\Resources\BlogCategories\Schemas;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\IconEntry;

class BlogCategoryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make('Category Information')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name')
                            ->label('Name')
                            ->weight('bold'),

                        TextEntry::make('slug')
                            ->badge(),

                        TextEntry::make('description')
                            ->prose()
                            ->columnSpanFull()
                            ->placeholder('No description'),
                    ]),

                Section::make('SEO Meta')
                    ->schema([
                        TextEntry::make('meta_title')
                            ->label('Meta Title')
                            ->placeholder('-'),

                        TextEntry::make('meta_description')
                            ->label('Meta Description')
                            ->columnSpanFull()
                            ->placeholder('-'),

                        TextEntry::make('meta_keywords')
                            ->label('Meta Keywords')
                            ->placeholder('-'),
                    ]),

                Section::make('Status')
                    ->columns(2)
                    ->schema([
                        IconEntry::make('is_visible')
                            ->label('Visible')
                            ->boolean(),

                        TextEntry::make('created_at')
                            ->label('Created')
                            ->dateTime('d/m/Y H:i'),

                        TextEntry::make('updated_at')
                            ->label('Updated')
                            ->since(),
                    ]),
            ]);
    }
}