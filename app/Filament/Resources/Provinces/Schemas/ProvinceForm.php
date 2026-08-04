<?php

namespace App\Filament\Resources\Provinces\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ProvinceForm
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
                            ->helperText('Định danh duy nhất, ví dụ: hanoi, saigon, danang'),
                    ]),

                Section::make('Tên tỉnh thành đa ngôn ngữ')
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
