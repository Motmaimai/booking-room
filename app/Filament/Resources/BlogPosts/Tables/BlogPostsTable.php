<?php

namespace App\Filament\Resources\BlogPosts\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BlogPostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')

            ->columns([
                ImageColumn::make('banner')
                    ->label('Banner')
                    ->height(50)
                    ->disk('public')
                    ->toggleable(),

                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->limit(60),

                TextColumn::make('blogAuthor.name')
                    ->label('Author')
                    ->sortable()
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('blogCategory.name')
                    ->label('Category')
                    ->badge()
                    ->sortable()
                    ->toggleable(),

                IconColumn::make('published_at')
                    ->label('Published')
                    ->boolean(fn ($record) => filled($record->published_at))
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-clock')
                    ->trueColor('success')
                    ->falseColor('gray')
                    ->sortable(),

                TextColumn::make('published_at')
                    ->label('Publish Date')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])

            ->filters([
                SelectFilter::make('blog_category_id')
                    ->relationship('blogCategory', 'name')
                    ->label('Category'),

                Filter::make('published')
                    ->label('Published')
                    ->query(fn (Builder $query) =>
                        $query->whereNotNull('published_at')
                    ),

                Filter::make('draft')
                    ->label('Draft')
                    ->query(fn (Builder $query) =>
                        $query->whereNull('published_at')
                    ),

                TrashedFilter::make(),
            ])

            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])

            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}