<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Models\Category;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CategoryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Thông tin chung')->schema([
                    TextEntry::make('id')
                        ->label('ID'),

                    TextEntry::make('slug')
                        ->label('Slug định danh'),

                    TextEntry::make('icon')
                        ->label('Biểu tượng')
                        ->placeholder('-'),

                    RepeatableEntry::make('translations')
                        ->label('Bản dịch đa ngôn ngữ')
                        ->schema([
                            TextEntry::make('locale')
                                ->label('Mã ngôn ngữ')
                                ->badge(),
                            TextEntry::make('name')
                                ->label('Tên hiển thị'),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),

                    TextEntry::make('created_at')
                        ->label('Ngày tạo')
                        ->dateTime()
                        ->placeholder('-'),

                    TextEntry::make('updated_at')
                        ->label('Ngày cập nhật')
                        ->dateTime()
                        ->placeholder('-'),

                        ])->columnSpanFull()

            ]);
    }
}
