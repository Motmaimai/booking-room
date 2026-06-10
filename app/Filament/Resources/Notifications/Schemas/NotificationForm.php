<?php

namespace App\Filament\Resources\Notifications\Schemas;

use App\Models\Notification;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class NotificationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Thay thế Card bằng Section chuẩn Filament v3
                Section::make('Cấu hình nội dung thông báo')
                    ->description('Thiết lập đối tượng nhận và nội dung hiển thị gửi tới người dùng.')
                    ->schema([

                        // 1. Radio ảo để phân tách luồng gửi thông báo
                        Radio::make('target_type')
                            ->label('Đối tượng nhận thông báo')
                            ->options([
                                'global' => 'Toàn bộ hệ thống (Mọi User đều thấy)',
                                'specific' => 'Gửi đích danh (Chỉ User được chọn thấy)',
                            ])
                            ->default('global')
                            ->reactive()
                            ->afterStateHydrated(function ($set, $state, $record) {
                                // Khi sửa bản ghi, nếu đã có user_id sẵn thì tự chuyển Radio sang 'specific'
                                if ($record && $record->user_id) {
                                    $set('target_type', 'specific');
                                }
                            }),

                        // 2. Ô tìm kiếm User - Tìm theo cả Tên và Email để tránh trùng lặp
                        Select::make('user_id')
                            ->label('Chọn User nhận')
                            ->relationship(
                                name: 'user',
                                titleAttribute: 'name',
                                // Thêm custom query để lấy cả email phục vụ việc render nhãn
                                modifyQueryUsing: fn ($query) => $query->select(['id', 'name', 'email'])
                            )
                            // Cấu hình nhãn hiển thị dạng: Nguyễn Văn A (email@gmail.com)
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->name} ({$record->email})")

                            // ĐƯỢC FIX TẠI ĐÂY: Truyền mảng các cột cần search thẳng vào trong hàm searchable()
                            ->searchable(['name', 'email'])

                            ->preload()
                            ->required(fn ($get) => $get('target_type') === 'specific')
                            ->visible(fn ($get) => $get('target_type') === 'specific'),

                        // 3. Tiêu đề thông báo
                        TextInput::make('title')
                            ->label('Tiêu đề thông báo')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Ví dụ: Cập nhật hành trình mới'),

                        // 4. Nội dung chi tiết thông báo
                        Textarea::make('content')
                            ->label('Nội dung chi tiết')
                            ->required()
                            ->rows(4)
                            ->placeholder('Nhập nội dung gửi tới người dùng...'),

                        // 5. Kiểu hiển thị phân màu (được gọi từ danh sách biến hằng số trong Model)
                        Select::make('type')
                            ->label('Loại hiển thị (Màu sắc)')
                            ->options(Notification::getTypes())
                            ->default(Notification::TYPE_INFO)
                            ->required(),

                        // 6. Icon đại diện của thông báo bên Front-end
                        TextInput::make('icon')
                            ->label('Icon hiển thị (FontAwesome)')
                            ->default('fa-bell')
                            ->required()
                            ->placeholder('Ví dụ: fa-gift, fa-bullhorn, fa-bell'),

                        // 7. Đường dẫn điều hướng mở rộng
                        TextInput::make('action_url')
                            ->label('Đường dẫn điều hướng (Nếu có)')
                            ->placeholder('Ví dụ: /user/my-bookings')
                            ->maxLength(255),

                    ])->columns(1)
            ])->columns(1);
    }
}
