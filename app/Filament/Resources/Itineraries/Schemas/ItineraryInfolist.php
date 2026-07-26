<?php

namespace App\Filament\Resources\Itineraries\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ItineraryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Thông tin tổng quan')
                    ->schema([
                        TextEntry::make('id')
                            ->label('ID Lịch trình')
                            ->copyable(),

                        TextEntry::make('user.name')
                            ->label('Tác giả')
                            ->icon('heroicon-m-user'),

                        TextEntry::make('title')
                            ->label('Tiêu đề')
                            ->columnSpanFull()
                            ->weight('bold'),

                        TextEntry::make('slug')
                            ->label('Đường dẫn Slug')
                            ->copyable(),

                        TextEntry::make('total_days')
                            ->label('Tổng số ngày')
                            ->badge()
                            ->color('info'),

                        TextEntry::make('views')
                            ->label('Lượt xem')
                            ->numeric()
                            ->badge()
                            ->color('gray'),

                        IconEntry::make('is_published')
                            ->label('Trạng thái công khai')
                            ->boolean(),
                    ])->columns(2),

                Section::make('Hình ảnh & Nội dung chi tiết')
                    ->schema([
                        ImageEntry::make('thumbnail')
                            ->label('Ảnh Thumbnail')
                            ->disk('public')
                            ->width(200)
                            ->height(120)
                            ->placeholder('Không có ảnh'),

                        TextEntry::make('description')
                            ->label('Mô tả lịch trình')
                            ->html()
                            ->placeholder('Chưa có mô tả chi tiết')
                            ->columnSpanFull(),
                    ]),

                Section::make('Thông tin thời gian')
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Ngày tạo')
                            ->dateTime('d/m/Y H:i:s')
                            ->placeholder('-'),

                        TextEntry::make('updated_at')
                            ->label('Cập nhật gần nhất')
                            ->dateTime('d/m/Y H:i:s')
                            ->placeholder('-'),
                    ])->columns(2),
            ]);
    }
}
