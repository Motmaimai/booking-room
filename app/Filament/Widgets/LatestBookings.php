<?php

namespace App\Filament\Widgets;

use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use App\Models\Booking;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;

class LatestBookings extends TableWidget
{
    // Cấu hình độ rộng (Chiếm toàn bộ màn hình tương tự như danh sách bài đăng)
    protected int | array | string $columnSpan = 'full';

    protected static ?string $heading = 'Đơn đặt phòng (Bookings) mới nhất';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                // Eager load các quan hệ nếu có (hotel, roomType) để tối ưu query
                Booking::query()->latest()->limit(5)
            )
            ->columns([
                TextColumn::make('booking_code')
                    ->label('Mã đơn')
                    ->searchable()
                    ->fontFamily('mono')
                    ->weight('bold')
                    ->copyable() // Cho phép admin click sao chép nhanh mã đơn
                    ->color('primary'),

                TextColumn::make('customer_name')
                    ->label('Khách hàng')
                    ->searchable()
                    ->description(fn (Booking $record): string => $record->customer_phone), // Hiện số điện thoại ngay bên dưới tên

                TextColumn::make('roomType.name') // Hiển thị loại phòng (Quan hệ roomType)
                    ->label('Loại phòng')
                    ->description(fn (Booking $record): string => "Số lượng: {$record->rooms} phòng"), // Hiện số lượng phòng đặt

                TextColumn::make('check_in_date')
                    ->label('Thời gian lưu trú')
                    ->dateTime('d/m/Y')
                    ->description(fn (Booking $record): string => 'Đến: ' . $record->check_out_date->format('d/m/Y')), // Kết hợp check-out bên dưới

                TextColumn::make('total_price')
                    ->label('Tổng tiền')
                    ->money('VND') // Tự động định dạng tiền tệ VNĐ
                    ->weight('bold')
                    ->color('success'),

                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Booking::STATUS_PENDING => 'warning',
                        Booking::STATUS_CONFIRMED => 'info',
                        Booking::STATUS_CHECKED_IN => 'primary',
                        Booking::STATUS_CHECKED_OUT => 'success',
                        Booking::STATUS_CANCELLED => 'danger',
                        default => 'gray',
                    })
                    // Sử dụng attribute / hàm dịch trạng thái có sẵn trong Model của bạn
                    ->formatStateUsing(fn (Booking $record): string => $record->status_title),
            ])
            ->actions([
                // Nhóm các hành động xử lý đơn hàng cho gọn giao diện
                ActionGroup::make([
                    // 1. Xác nhận đơn
                    Action::make('confirm')
                        ->label('Xác nhận đơn')
                        ->icon('heroicon-m-check-circle')
                        ->color('info')
                        ->visible(fn (Booking $record): bool => $record->status === Booking::STATUS_PENDING)
                        ->action(function (Booking $record) {
                            $record->update(['status' => Booking::STATUS_CONFIRMED]);
                            Notification::make()->title('Đã xác nhận đơn đặt phòng!')->success()->send();
                        }),

                    // 2. Khách nhận phòng
                    Action::make('check_in')
                        ->label('Khách nhận phòng')
                        ->icon('heroicon-m-arrow-right-on-rectangle')
                        ->color('primary')
                        ->visible(fn (Booking $record): bool => $record->status === Booking::STATUS_CONFIRMED)
                        ->action(function (Booking $record) {
                            $record->update(['status' => Booking::STATUS_CHECKED_IN]);
                            Notification::make()->title('Đã cập nhật trạng thái: Đã nhận phòng!')->success()->send();
                        }),

                    // 3. Khách trả phòng
                    Action::make('check_out')
                        ->label('Khách trả phòng')
                        ->icon('heroicon-m-arrow-left-on-rectangle')
                        ->color('success')
                        ->visible(fn (Booking $record): bool => $record->status === Booking::STATUS_CHECKED_IN)
                        ->action(function (Booking $record) {
                            $record->update(['status' => Booking::STATUS_CHECKED_OUT]);
                            Notification::make()->title('Đã cập nhật trạng thái: Đã trả phòng!')->success()->send();
                        }),

                    // 4. Hủy đơn
                    Action::make('cancel')
                        ->label('Hủy đơn đặt phòng')
                        ->icon('heroicon-m-x-circle')
                        ->color('danger')
                        ->requiresConfirmation() // Đưa ra cảnh báo xác nhận trước khi hủy
                        ->visible(fn (Booking $record): bool => in_array($record->status, [Booking::STATUS_PENDING, Booking::STATUS_CONFIRMED]))
                        ->action(function (Booking $record) {
                            $record->update(['status' => Booking::STATUS_CANCELLED]);
                            Notification::make()->title('Đã hủy đơn đặt phòng này')->danger()->send();
                        }),
                ])
                ->label('Xử lý')
                ->icon('heroicon-m-ellipsis-vertical')
                ->size('sm')
                ->color('gray')
                ->button(),
            ]);
    }
}
