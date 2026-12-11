<?php

namespace App\Filament\Resources\BlogCategories\Schemas;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\RichEditor;
use App\Services\Media\ImageUploadService;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

class BlogCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                
                Section::make('Content')
                ->schema([
                    TextInput::make('name')
                        ->label('Tên danh mục')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, callable $set) =>
                            $set('slug', str($state)->slug())
                        ),

                    TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->helperText('Tự động tạo từ tên, có thể chỉnh sửa'),
                ])->columns(2),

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

                RichEditor::make('description')
                    ->saveUploadedFileAttachmentUsing(fn (RichEditor $component, $file) => app(ImageUploadService::class)
                        ->storeAttachment($file, $component->getStatePath(), $component->getFileAttachmentsDiskName(), $component->getFileAttachmentsDirectory(), $component->getFileAttachmentsVisibility()))
                    ->label('Nội dung')
                    ->required()
                    ->columnSpanFull(),

                Toggle::make('is_visible')
                    ->label('Hiển thị')
                    ->default(false),
            ])
            ->columns(1);
    }
}
