<?php

namespace App\Filament\Resources\BlogAuthors\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class BlogAuthorsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')

            ->columns([
                ImageColumn::make('photo')
                    ->label('Avatar')
                    ->circular()
                    ->defaultImageUrl(url('/images/default-avatar.png'))
                    ->toggleable(),

                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),

                TextColumn::make('email')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Đã copy email')
                    ->icon('heroicon-o-envelope')
                    ->toggleable(),

                TextColumn::make('github_handle')
                    ->label('GitHub')
                    ->icon('heroicon-o-code-bracket')
                    ->formatStateUsing(fn ($state) => $state ? "@{$state}" : null)
                    ->url(
                        fn ($record) => $record->github_handle
                            ? "https://github.com/{$record->github_handle}"
                            : null,
                        true
                    )
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('twitter_handle')
                    ->label('Twitter')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->formatStateUsing(fn ($state) => $state ? "@{$state}" : null)
                    ->url(
                        fn ($record) => $record->twitter_handle
                            ? "https://twitter.com/{$record->twitter_handle}"
                            : null,
                        true
                    )
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])

            ->filters([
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