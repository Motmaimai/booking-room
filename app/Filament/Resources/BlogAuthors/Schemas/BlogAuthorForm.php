<?php

namespace App\Filament\Resources\BlogAuthors\Schemas;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\FileUpload;
use App\Services\Media\ImageUploadService;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;

class BlogAuthorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Information')
                ->schema([
                    TextInput::make('name')
                    ->label('Tên tác giả')
                    ->required()
                    ->maxLength(255),

                    TextInput::make('email')
                        ->label('Email')
                        ->email()
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(255),

                ])->columns(1),

                Section::make('Social network')
                ->schema([
                    Textarea::make('bio')
                    ->label('Tiểu sử')
                    ->rows(4)
                    ->columnSpanFull(),

                    TextInput::make('github_handle')
                        ->label('GitHub')
                        ->placeholder('username')
                        ->prefix('github.com/')
                        ->maxLength(255),

                    TextInput::make('twitter_handle')
                        ->label('Twitter/X')
                        ->placeholder('username')
                        ->prefix('x.com/')
                        ->maxLength(255),

                ])->columns(2),

                Section::make('File data')
                ->schema([

                    FileUpload::make('photo')
                        ->label('Ảnh đại diện')
                        ->image()
                        ->directory('blog-authors')
                        ->maxSize(config('image.profiles.author.kib'))
                        ->saveUploadedFileUsing(fn (FileUpload $component, $file) => app(ImageUploadService::class)
                            ->store($file, 'author', $component->getStatePath(), $component->getDiskName(), $component->getDirectory(), $component->getVisibility()))
                        ->imageEditor()
                        ->avatar()
                        ->nullable(),

                ])->columns(1),

            ])
            ->columns(1);
    }
}
