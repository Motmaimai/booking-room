<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\IconEntry;
use Filament\Support\Enums\FontWeight;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make('User Information')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name')
                            ->size('lg')
                            ->weight(FontWeight::Bold),

                        TextEntry::make('email')
                            ->copyable()
                            ->icon('heroicon-o-envelope'),
                    ]),

                // SECTION MỚI: Giám sát Trạng thái & Thiết bị của User
                Section::make('Activity Logs & Device')
                    ->description('Theo dõi trạng thái hoạt động và thông tin thiết bị cuối của người dùng.')
                    ->columns(3) // Chia làm 3 cột nhìn cho thoáng và cân đối
                    ->schema([

                        // 1. Trạng thái Online/Offline
                        TextEntry::make('last_seen_at')
                            ->label('Trạng thái hiện tại')
                            ->badge()
                            ->getStateUsing(function ($record) {
                                if ($record->isOnline()) {
                                    return 'Đang Online';
                                }
                                return $record->last_seen_at ? 'Mất kết nối' : 'Chưa từng truy cập';
                            })
                            ->color(fn ($state) => match ($state) {
                                'Đang Online' => 'success',
                                'Mất kết nối' => 'gray',
                                default => 'danger',
                            })
                            // SỬA TẠI ĐÂY: Thay ->description bằng ->helperText
                            ->helperText(fn ($record) => $record->last_seen_at ? 'Hoạt động cuối: ' . $record->last_seen_at->diffForHumans() : null),

                        // 2. Địa chỉ IP
                        TextEntry::make('ip_address')
                            ->label('Địa chỉ IP cuối')
                            ->icon('heroicon-o-identification')
                            ->copyable()
                            ->copyMessage('Đã sao chép IP thành công')
                            ->placeholder('Chưa có dữ liệu IP'),

                        // 3. Loại thiết bị (Desktop, Phone, Tablet)
                        TextEntry::make('device_type')
                            ->label('Loại thiết bị')
                            ->badge()
                            ->icon(fn ($state): string => match ($state) {
                                'Phone' => 'heroicon-o-phone',
                                'Tablet' => 'heroicon-o-tablet',
                                'Robot/Crawler' => 'heroicon-o-cpu-chip',
                                default => 'heroicon-o-computer-desktop',
                            })
                            ->color(fn ($state) => match ($state) {
                                'Phone' => 'info',
                                'Tablet' => 'warning',
                                default => 'gray',
                            })
                            ->placeholder('Không rõ'),

                        // 4. Chi tiết Trình duyệt (Browser) - Chiếm 1 cột
                        TextEntry::make('browser_name')
                            ->label('Trình duyệt sử dụng')
                            ->icon('heroicon-o-globe-alt')
                            ->getStateUsing(fn ($record) => $record->browser_name ? $record->browser_name . ' (v' . $record->browser_version . ')' : null)
                            ->placeholder('Chưa có dữ liệu'),

                        // 5. Chi tiết Hệ điều hành (OS) - Chiếm 1 cột
                        TextEntry::make('platform_name')
                            ->label('Hệ điều hành (OS)')
                            ->icon('heroicon-o-squares-plus')
                            ->getStateUsing(fn ($record) => $record->platform_name ? $record->platform_name . ' ' . $record->platform_version : null)
                            ->placeholder('Chưa có dữ liệu'),

                        // 6. Dòng máy / Model thiết bị (Chỉ xuất hiện khi dùng Mobile/Tablet)
                        TextEntry::make('device_model')
                            ->label('Tên dòng máy')
                            ->icon('heroicon-o-device-phone-mobile')
                            ->placeholder('Máy tính (PC/Laptop)'),
                    ]),

                Section::make('Email Verification')
                    ->columns(2)
                    ->schema([
                        IconEntry::make('email_verified_at')
                            ->label('Email Verified')
                            ->boolean(fn ($state) => $state !== null),

                        TextEntry::make('email_verified_at')
                            ->label('Verified At')
                            ->dateTime()
                            ->placeholder('Not verified'),
                    ]),

                Section::make('Security')
                    ->schema([
                        TextEntry::make('password')
                            ->label('Password')
                            ->state('********')
                            ->badge()
                            ->color('gray'),
                    ]),

                Section::make('System')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Created')
                            ->dateTime(),

                        TextEntry::make('updated_at')
                            ->label('Updated')
                            ->since(),
                    ]),

                // SECTION: Thông tin Ví điện tử
                Section::make('Thông tin Ví (Wallet)')
                    ->description('Số dư hiện tại và trạng thái tài khoản ví.')
                    ->columns(3)
                    ->schema([
                        // Hiển thị số dư khả dụng
                        TextEntry::make('wallet.balance')
                            ->label('Số dư khả dụng')
                            ->money('VND') // Tự động format tiền tệ
                            ->color('success')
                            ->weight(FontWeight::Bold),

                        // Hiển thị số dư đang bị đóng băng (ký quỹ)
                        TextEntry::make('wallet.frozen_balance')
                            ->label('Số dư ký quỹ')
                            ->money('VND')
                            ->color('warning'),

                        // Hiển thị loại ví
                        TextEntry::make('wallet.type')
                            ->label('Loại ví')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                \App\Models\Wallet::TYPE_ADMIN => 'danger',
                                \App\Models\Wallet::TYPE_HOTEL => 'info',
                                default => 'primary',
                            })
                            ->formatStateUsing(fn ($state) => strtoupper($state)),
                    ])
                    // Chỉ hiển thị section này nếu user thực sự có ví
                    ->visible(fn ($record) => $record->wallet()->exists()),

            ]);
    }
}
