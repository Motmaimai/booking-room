<?php

namespace App\Filament\Resources\Notifications\Tables;

use App\Models\Notification;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class NotificationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // Mặc định đẩy thông báo mới tạo lên đầu bảng
            ->defaultSort('created_at', 'desc')

            ->columns([
                // 1. Tiêu đề thông báo
                TextColumn::make('title')
                    ->label('Tiêu đề')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->wrap(), // Tự động xuống dòng nếu tiêu đề quá dài

                // 2. Nội dung tóm tắt thông báo
                TextColumn::make('content')
                    ->label('Nội dung')
                    ->searchable()
                    ->limit(50) // Giới hạn hiển thị 50 ký tự trên table để tránh nát dòng
                    ->color('gray'),

                // 3. Đối tượng nhận (Hệ thống hoặc User đích danh kèm Email)
                TextColumn::make('user.name')
                    ->label('Đối tượng nhận')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        // Cho phép admin gõ ô search để tìm đích danh người nhận theo tên/email
                        return $query->whereHas('user', function ($q) use ($search) {
                            $q->where('name', 'like', "%{$search}%")
                              ->orWhere('email', 'like', "%{$search}%");
                        });
                    })
                    ->getStateUsing(fn ($record) => $record->user_id ? "{$record->user->name} ({$record->user->email})" : 'Toàn hệ thống')
                    ->badge()
                    // Toàn hệ thống màu xanh lá (success), gửi đích danh màu xanh dương (info)
                    ->color(fn ($state) => $state === 'Toàn hệ thống' ? 'success' : 'info')
                    ->icon(fn ($state) => $state === 'Toàn hệ thống' ? 'heroicon-m-globe-alt' : 'heroicon-m-user'),

                // 4. Phân loại màu sắc Alert
                TextColumn::make('type')
                    ->label('Loại')
                    ->badge()
                    ->colors([
                        'info' => Notification::TYPE_INFO,
                        'success' => Notification::TYPE_SUCCESS,
                        'warning' => Notification::TYPE_WARNING,
                        'danger' => Notification::TYPE_DANGER,
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        Notification::TYPE_INFO => 'Hệ thống',
                        Notification::TYPE_SUCCESS => 'Chúc mừng',
                        Notification::TYPE_WARNING => 'Cảnh báo',
                        Notification::TYPE_DANGER => 'Khẩn cấp',
                        default => ucfirst($state),
                    })
                    ->sortable(),

                // 5. Biểu tượng hiển thị bên ngoài
                TextColumn::make('icon')
                    ->label('Icon Class')
                    ->fontFamily('mono')
                    ->color('gray')
                    ->toggleable(isToggledHiddenByDefault: true),

                // 6. Thời gian khởi tạo thông báo
                TextColumn::make('created_at')
                    ->label('Ngày tạo')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])

            ->filters([
                // Bộ lọc nhanh để Admin lọc ra thông báo tổng hoặc thông báo cá nhân
                SelectFilter::make('target_type')
                    ->label('Lọc theo đối tượng')
                    ->options([
                        'global' => 'Toàn bộ hệ thống',
                        'specific' => 'Gửi đích danh User',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['value'] === 'global', fn ($q) => $q->whereNull('user_id'))
                            ->when($data['value'] === 'specific', fn ($q) => $q->whereNotNull('user_id'));
                    }),

                // Bộ lọc nhanh theo màu sắc/loại thông báo
                SelectFilter::make('type')
                    ->label('Lọc theo loại')
                    ->options(Notification::getTypes()),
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
