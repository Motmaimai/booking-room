<?php

namespace App\Filament\Resources\BlogPosts\Schemas;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\FileUpload;
use App\Services\Media\ImageUploadService;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Section;

class BlogPostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make('Category')
                ->schema([
                    Select::make('blog_author_id')
                        ->label('Tác giả')
                        ->relationship('blogAuthor', 'name')
                        ->searchable()
                        ->preload()
                        ->nullable(),

                    Select::make('blog_category_id')
                        ->label('Danh mục')
                        ->relationship('blogCategory', 'name')
                        ->searchable()
                        ->preload()
                        ->nullable(),

                    DatePicker::make('published_at')
                        ->label('Publish Date')
                        ->native(false)
                        ->nullable(),
                ])->columns(3),

                Section::make('Content')
                ->schema([
                    TextInput::make('title')
                        ->label('Tiêu đề')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, callable $set) =>
                            $set('slug', str($state)->slug())
                        )
                        ->columnSpanFull(),

                    TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(255)
                        ->helperText('Tự động tạo từ tiêu đề, có thể chỉnh sửa')
                        ->columnSpanFull(),

                    Textarea::make('excerpt')
                        ->label('Mô tả ngắn')
                        ->rows(3)
                        ->columnSpanFull(),

                    RichEditor::make('content')
                        ->saveUploadedFileAttachmentUsing(fn (RichEditor $component, $file) => app(ImageUploadService::class)
                            ->storeAttachment($file, $component->getStatePath(), $component->getFileAttachmentsDiskName(), $component->getFileAttachmentsDirectory(), $component->getFileAttachmentsVisibility()))
                        ->label('Nội dung')
                        ->required()
                        ->columnSpanFull(),
                ])->columns(1),

                Section::make('Meta Data')
                ->schema([
                    TextInput::make('meta_title')
                    ->label('Meta title')
                    ->maxLength(255)
                    ->columnSpanFull(),

                    TextInput::make('meta_description')
                    ->label('Meta description')
                    ->maxLength(255)
                    ->columnSpanFull(),

                    TextInput::make('meta_keywords')
                    ->label('Meta keywords')
                    ->maxLength(255)
                    ->columnSpanFull(),

                ])->columns(1),

                Section::make('File data')
                ->schema([
                    FileUpload::make('banner')
                        ->label('Image banner')
                        ->image()
                        ->directory('blog-posts')
                        ->disk('public')
                        ->maxSize(config('image.profiles.banner.kib'))
                        ->saveUploadedFileUsing(fn (FileUpload $component, $file) => app(ImageUploadService::class)
                            ->store($file, 'banner', $component->getStatePath(), $component->getDiskName(), $component->getDirectory(), $component->getVisibility()))
                        ->imageEditor()
                        ->multiple(false)
                        ->nullable()
                        ->columnSpanFull(),

                ])->columns(1),

            ])
            ->columns(1);
    }
}
