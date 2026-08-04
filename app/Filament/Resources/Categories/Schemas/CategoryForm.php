<?php

namespace App\Filament\Resources\Categories\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Thông tin chung')
                    ->schema([
                        TextInput::make('slug')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255)
                            ->helperText('Định danh duy nhất, ví dụ: coffee, eatery'),

                        TextInput::make('icon')
                            ->maxLength(255)
                            ->helperText('Biểu tượng emoji hoặc icon (vd: ☕)'),
                    ])->columns(2),

                Section::make('Tên hiển thị đa ngôn ngữ')
                    ->schema([
                        Repeater::make('translations')
                            ->relationship()
                            ->schema([
                                Select::make('locale')
                                    ->options([
                                        'vi' => 'Tiếng Việt (vi)',
                                        'en' => 'English (en)',
                                    ])
                                    ->required()
                                    ->distinct()
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems(),

                                TextInput::make('name')
                                    ->required()
                                    ->maxLength(255),
                            ])
                            ->columns(2)
                            ->defaultItems(2)
                            ->addActionLabel('Thêm ngôn ngữ')
                            ->reorderable(false)
                    ])
            ]);
    }
}
