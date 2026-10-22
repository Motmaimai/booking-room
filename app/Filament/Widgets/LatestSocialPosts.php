<?php

namespace App\Filament\Widgets;

use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Place; // Sử dụng model Place của bạn
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;

class LatestSocialPosts extends TableWidget
{
    // Cấu hình độ rộng hiển thị (Chiếm toàn bộ hoặc 2/3 màn hình tùy layout)
    protected int | array | string $columnSpan = 'full';

    protected static ?string $heading = 'Bài đăng Check-in / Địa điểm mới nhất';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                // Lấy ra danh sách các địa điểm check-in mới nhất kèm quan hệ user và ảnh chính
                Place::query()->latest()->limit(5)
            )
            ->columns([
                ImageColumn::make('primaryImage.image') // Lấy quan hệ ảnh chính từ model
                    ->label('Ảnh bìa')
                    ->disk('public')
                    ->circular()
                    ->defaultImageUrl(asset('images/default/default-cover-photo.png')), // Ảnh thay thế nếu trống

                TextColumn::make('title')
                    ->label('Địa điểm check-in')
                    ->searchable()
                    ->wrap()
                    ->description(fn (Place $record): string => Str::limit(strip_tags($record->description), 50)), // Mô tả ngắn

                TextColumn::make('user.name') // Quan hệ người đăng
                    ->label('Người đăng')
                    ->icon('heroicon-m-user')
                    ->color('gray'),

                TextColumn::make('city')
                    ->label('Thành phố')
                    ->badge()
                    ->color('info'),

                TextColumn::make('views')
                    ->label('Lượt xem')
                    ->numeric()
                    ->alignCenter(),

                IconColumn::make('is_published') // Trạng thái kiểm duyệt
                    ->label('Trạng thái')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),

                TextColumn::make('created_at')
                    ->label('Thời gian')
                    ->dateTime('H:i d/m/Y')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->actions([
                // Thao tác duyệt bài nhanh ngay trên Dashboard
                Action::make('toggle_publish')
                    ->label(fn (Place $record): string => $record->is_published ? 'Ẩn bài' : 'Duyệt bài')
                    ->icon(fn (Place $record): string => $record->is_published ? 'heroicon-m-eye-slash' : 'heroicon-m-check')
                    ->color(fn (Place $record): string => $record->is_published ? 'warning' : 'success')
                    ->requiresConfirmation()
                    ->action(function (Place $record) {
                        $record->update([
                            'is_published' => !$record->is_published
                        ]);

                        Notification::make()
                            ->title($record->is_published ? 'Đã duyệt bài viết!' : 'Đã ẩn bài viết thành công')
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
