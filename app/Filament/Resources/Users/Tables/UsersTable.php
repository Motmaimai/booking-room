<?php

namespace App\Filament\Resources\Users\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use App\Models\User;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                // 1. Trạng thái hoạt động (Chấm xanh Online / Xám Offline)
                TextColumn::make('last_seen_at')
                    ->label('Trạng thái')
                    ->badge()
                    // Nếu thời gian tương tác cuối < 5 phút thì coi là Online
                    ->getStateUsing(function ($record) {
                        if ($record->isOnline()) {
                            return 'Online';
                        }
                        return $record->last_seen_at ? 'Offline' : 'Chưa vào';
                    })
                    ->color(fn ($state) => match ($state) {
                        'Online' => 'success',
                        'Offline' => 'gray',
                        default => 'danger',
                    })
                    ->description(fn ($record) => $record->last_seen_at ? 'Xem: ' . $record->last_seen_at->diffForHumans() : null)
                    ->sortable(),

                TextColumn::make('name')
                    ->searchable(),

                TextColumn::make('email')
                    ->label('Email address')
                    ->searchable(),

                TextColumn::make('status')
                    ->label('Tài khoản')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        User::STATUS_ACTIVE => 'Hoạt động',
                        User::STATUS_BLOCKED => 'Đã khóa',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        User::STATUS_ACTIVE => 'success',
                        User::STATUS_BLOCKED => 'danger',
                        default => 'gray',
                    })
                    ->icon(fn (string $state): string => match ($state) {
                        User::STATUS_ACTIVE => 'heroicon-o-check-circle',
                        User::STATUS_BLOCKED => 'heroicon-o-x-circle',
                        default => 'heroicon-o-question-mark-circle',
                    })
                    ->sortable()
                    ->searchable(),

                // 2. Loại thiết bị (Hiện icon tương ứng: Desktop, Phone, Tablet...)
                TextColumn::make('device_type')
                    ->label('Loại thiết bị')
                    ->badge()
                    ->icon(fn (string $state): string => match ($state) {
                        'Phone' => 'heroicon-o-phone',
                        'Tablet' => 'heroicon-o-tablet',
                        'Robot/Crawler' => 'heroicon-o-cpu-chip',
                        default => 'heroicon-o-computer-desktop',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Phone' => 'info',
                        'Tablet' => 'warning',
                        default => 'gray',
                    })
                    ->sortable()
                    ->toggleable(),

                // 3. Trình duyệt & Hệ điều hành (Gộp chung vào 1 cột cho gọn và chuyên nghiệp)
                TextColumn::make('browser_name')
                    ->label('Trình duyệt / OS')
                    // Dòng chính hiện: Tên trình duyệt + Version
                    ->formatStateUsing(fn ($state, $record) => $state . " (v" . strtok($record->browser_version, '.') . ")")
                    // Dòng phụ ở dưới hiện: Hệ điều hành + Dòng máy (nếu có)
                    ->description(function ($record) {
                        $os = $record->platform_name . " " . $record->platform_version;
                        return $record->device_model ? "{$os} | Thiết bị: {$record->device_model}" : $os;
                    })
                    ->searchable(['browser_name', 'platform_name', 'device_model'])
                    ->toggleable(),

                // 4. Địa chỉ IP của user
                TextColumn::make('ip_address')
                    ->label('Địa chỉ IP')
                    ->copyable() // Cho phép admin bấm vào để copy nhanh IP
                    ->copyMessage('Đã sao chép IP')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('roles.name')
                    ->badge()
                    ->separator(',')
                    ->label('Roles'),
                ToggleColumn::make('is_verified')
                    ->label('Đã xác thực')
                    ->sortable(),

                // Thêm cột locale (dạng văn bản bình thường)
                TextColumn::make('locale')
                    ->label('Ngôn ngữ')
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('email_verified_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
