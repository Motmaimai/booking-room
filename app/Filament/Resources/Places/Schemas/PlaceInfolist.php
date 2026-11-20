<?php

namespace App\Filament\Resources\Places\Schemas;

use App\Models\Place;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PlaceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                // KHỐI 1: CHI TIẾT BÀI VIẾT (Chiếm toàn bộ chiều rộng hoặc tự co giãn)
                Section::make('Chi tiết bài đăng check-in')
                    ->collapsible()
                    ->components([
                        TextEntry::make('title')
                            ->label('Tiêu đề bài viết')
                            ->weight('bold')
                            ->color('primary'),

                        TextEntry::make('description')
                            ->label('Nội dung mô tả')
                            ->html() // Tự động render HTML sạch từ RichEditor
                            ->placeholder('Không có nội dung mô tả'),
                    ]),

                // KHỐI 2: ĐỊA ĐIỂM & BẢN ĐỒ (Chia làm 2 cột bên trong bằng columns)
                Section::make('Địa điểm & Bản đồ')
                    ->icon('heroicon-o-map')
                    ->collapsible()
                    ->columns(2) // Chia đôi nội dung bên trong cực gọn không cần Group
                    ->components([
                        TextEntry::make('address')
                            ->label('Địa chỉ cụ thể')
                            ->icon('heroicon-m-map-pin')
                            ->columnSpanFull(),

                        TextEntry::make('province.name')
                            ->label('Thành phố')
                            ->badge()
                            ->color('info'),

                        TextEntry::make('category.name')
                            ->label('Danh mục')
                            ->badge()
                            ->color('warning'),

                        TextEntry::make('lat')
                            ->label('Vĩ độ (Latitude)')
                            ->icon('heroicon-m-arrows-right-left'),

                        TextEntry::make('lng')
                            ->label('Kinh độ (Longitude)')
                            ->icon('heroicon-m-arrows-up-down'),

                        TextEntry::make('location_state')
                            ->label('Trạng thái vị trí')
                            ->state(fn ($record) => \App\Filament\Resources\Places\PlaceLocationAdmin::state($record))
                            ->formatStateUsing(fn (string $state) => \App\Filament\Resources\Places\PlaceLocationAdmin::STATES[$state][0])
                            ->color(fn (string $state) => \App\Filament\Resources\Places\PlaceLocationAdmin::STATES[$state][1])
                            ->badge(),

                        TextEntry::make('location_source')
                            ->label('Nguồn tọa độ')
                            ->formatStateUsing(fn (?string $state) => ['user' => 'Người dùng (GPS / tự chọn)', 'admin' => 'Quản trị viên', 'geocoded' => 'Geocoding'][$state] ?? '—')
                            ->placeholder('—'),

                        TextEntry::make('geocode_candidate.reason')
                            ->label('Ghi chú vị trí')
                            ->placeholder('—'),
                    ]),

                // KHỐI 3: THÔNG TIN QUẢN TRỊ (Chia làm 4 cột hàng ngang cho gọn màn hình)
                Section::make('Thông tin quản trị')
                    ->columns([
                        'sm' => 2,
                        'lg' => 4,
                    ])
                    ->components([
                        TextEntry::make('user.name')
                            ->label('Người đăng bài')
                            ->icon('heroicon-m-user-circle')
                            ->weight('medium'),

                        IconEntry::make('is_published')
                            ->label('Trạng thái hiển thị')
                            ->boolean()
                            ->trueIcon('heroicon-o-check-circle')
                            ->falseIcon('heroicon-o-x-circle')
                            ->trueColor('success')
                            ->falseColor('danger'),

                        TextEntry::make('views')
                            ->label('Tổng lượt xem')
                            ->icon('heroicon-m-eye')
                            ->numeric()
                            ->badge()
                            ->color('success'),

                        TextEntry::make('created_at')
                            ->label('Thời gian đăng')
                            ->icon('heroicon-m-calendar-days')
                            ->dateTime('H:i d/m/Y'),
                    ]),

                // KHỐI 4: ẢNH CHECK-IN NỔI BẬT
                Section::make('Tất cả ảnh check-in')
                    ->collapsible()
                    ->components([
                        RepeatableEntry::make('images') // Gọi chuẩn quan hệ 'images' (hasMany) từ Model Place
                            ->label('') // Ẩn label tiêu đề của trường lặp cho thoáng giao diện
                            ->grid([
                                'default' => 2,
                                'sm' => 3,
                                'md' => 4, // Tự động chia thành lưới 4 cột ảnh trên màn hình admin dashboard
                            ])
                            ->schema([
                                ImageEntry::make('image') // Tên trường chứa link ảnh trong bảng place_images
                                    ->label('image')
                                    ->disk('public')
                                    ->width('100%')
                                    ->extraImgAttributes([
                                        'class' => 'rounded-lg object-cover w-full shadow-sm hover:scale-105 transition-transform duration-200',
                                    ])
                                    ->defaultImageUrl(asset('images/default-place.png')),
                            ])
                            ->placeholder('Bài viết này không có hình ảnh đính kèm.'),
                    ]),

            ]);
    }
}
