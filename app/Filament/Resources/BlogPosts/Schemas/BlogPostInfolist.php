<?php

namespace App\Filament\Resources\BlogPosts\Schemas;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ImageEntry;

class BlogPostInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make('Post Information')
                    ->columns(2)
                    ->schema([

                        TextEntry::make('title')
                            ->weight('bold')
                            ->size('lg')
                            ->columnSpanFull(),

                        TextEntry::make('slug')
                            ->badge(),

                        TextEntry::make('excerpt')
                            ->columnSpanFull()
                            ->prose()
                            ->placeholder('No excerpt'),
                    ]),

                Section::make('Banner')
                    ->schema([
                        ImageEntry::make('banner')
                            ->label('Banner Image')
                            ->disk('public')
                            ->columnSpanFull(),
                    ]),

                Section::make('Content')
                    ->schema([
                        TextEntry::make('content')
                            ->prose()
                            ->columnSpanFull(),
                    ]),

                Section::make('Author & Category')
                    ->columns(2)
                    ->schema([

                        TextEntry::make('author.name')
                            ->label('Author')
                            ->placeholder('-'),

                        TextEntry::make('category.name')
                            ->label('Category')
                            ->badge()
                            ->placeholder('-'),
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

                Section::make('Publish')
                    ->columns(2)
                    ->schema([

                        TextEntry::make('published_at')
                            ->label('Published At')
                            ->date(),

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