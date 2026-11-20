<?php

namespace App\Filament\Resources\Places\Tables;

use App\Filament\Resources\Places\PlaceLocationAdmin;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use App\Models\Notification as DbNotification;
use App\Models\Place;
use Illuminate\Support\Str;

class PlacesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('user.name')
                    ->label('Người đăng')
                    ->searchable()
                    ->sortable()
                    ->description(fn ($record) => $record->user?->email),

                TextColumn::make('title')
                    ->label('Tiêu đề')
                    ->searchable()
                    ->wrap() // Tự động xuống dòng nếu tiêu đề quá dài
                    ->description(function ($record)  {
                            return $record->description
                            ? Str::limit(strip_tags($record->description), 60, '...')
                            : 'Không có mô tả';
                        }
                    ),

                TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('address')
                    ->label('Địa chỉ')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('province.name')
                    ->label('Thành phố')
                    ->badge() // Biến thành dạng badge cho đẹp mắt
                    ->color('info')
                    ->searchable()
                    ->sortable(),

                PlaceLocationAdmin::column(),

                TextColumn::make('category.name')
                    ->label('Danh mục')
                    ->badge()
                    ->color('warning') // Có thể tùy chỉnh màu cho danh mục nếu thích
                    ->searchable()
                    ->sortable(),

                TextColumn::make('views')
                    ->label('Lượt xem')
                    ->numeric()
                    ->sortable()
                    ->alignCenter(),

                IconColumn::make('is_published')
                    ->label('Hiển thị')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),

                TextColumn::make('created_at')
                    ->label('Ngày tạo')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label('Cập nhật')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_published')
                    ->label('Trạng thái duyệt')
                    ->trueLabel('Đã duyệt')
                    ->falseLabel('Chờ duyệt'),
                PlaceLocationAdmin::filter(),
            ])
            ->recordActions([
                ViewAction::make()->label('Xem'),

                ActionGroup::make([
                    PlaceLocationAdmin::editAction(),
                    PlaceLocationAdmin::suggestAction(),
                    PlaceLocationAdmin::acceptSuggestionAction(),
                    PlaceLocationAdmin::verifyAction(),
                ])->label('Vị trí')->icon('heroicon-m-map-pin')->button()->size('sm')->color('gray'),

                // NÚT DUYỆT / BLOCK NHANH Ở ĐÂY BRO NHÉ
                Action::make('toggle_publish')
                    ->label(fn (Place $record): string => $record->is_published ? 'Block' : 'Duyệt bài')
                    ->icon(fn (Place $record): string => $record->is_published ? 'heroicon-m-eye-slash' : 'heroicon-m-check')
                    ->color(fn (Place $record): string => $record->is_published ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->action(function (Place $record) {
                        // Lưu lại trạng thái trước khi update để check điều kiện gửi thông báo công bằng
                        $oldStatus = $record->is_published;

                        $record->update([
                            'is_published' => !$oldStatus
                        ]);

                        // LOGIC GỬI THÔNG BÁO CHO USER (LƯU VÀO DATABASE)
                        if ($oldStatus) {
                            // Bài viết đang hiển thị mà bị bấm đổi trạng thái -> tức là bị BLOCK
                            DbNotification::create([
                                'user_id'    => $record->user_id, // Gửi cho chủ bài viết
                                'title'      => 'Bài viết của bạn đã bị từ chối công khai',
                                'content'    => "Bài viết \"{$record->title}\" đã bị block do nội dung không phù hợp hoặc vi phạm tiêu chuẩn cộng đồng hệ thống.",
                                'icon'       => 'heroicon-o-x-circle',
                                'type'       => DbNotification::TYPE_DANGER, // Gán loại Danger đỏ rực
                            ]);
                        } else {
                            // Bài viết đang ẩn được duyệt hiển thị -> ĐÃ DUYỆT CÔNG KHAI
                            DbNotification::create([
                                'user_id'    => $record->user_id,
                                'title'      => 'Bài viết của bạn đã được phê duyệt 🎉',
                                'content'    => "Chúc mừng! Bài viết \"{$record->title}\" đã được ban quản trị phê duyệt và hiển thị công khai trên ứng dụng.",
                                'icon'       => 'heroicon-o-check-circle',
                                'type'       => DbNotification::TYPE_SUCCESS, // Gán loại Success
                                'action_url' => "/place/{$record->slug}",
                            ]);
                        }

                        // Bắn thông báo Toast trên màn hình quản trị admin
                        FilamentNotification::make()
                            ->title($record->is_published ? 'Đã duyệt bài đăng thành công!' : 'Đã block bài đăng này!')
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    PlaceLocationAdmin::bulkGeocodeAction(),
                    DeleteBulkAction::make()->label('Xóa hàng loạt'),
                ])->label('Thao tác hàng loạt'),
            ]);
    }
}
