<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(3) // Chia layout thành 3 cột để tạo bố cục chính - phụ
                    ->schema([

                        // Khối bên trái: Thông tin cơ bản (Chiếm 2 cột)
                        Section::make('Thông tin tài khoản')
                            ->columnSpan(2)
                            ->schema([
                                TextInput::make('name')
                                    ->label('Họ và tên')
                                    ->required()
                                    ->maxLength(255),

                                TextInput::make('email')
                                    ->label('Địa chỉ Email')
                                    ->email()
                                    ->required()
                                    ->unique(ignoreRecord: true),

                                Select::make('roles')
                                    ->label('Vai trò / Phân quyền')
                                    ->multiple()
                                    ->relationship('roles', 'name')
                                    ->preload()
                                    ->searchable(),
                            ]),

                        // Khối bên phải: Trạng thái & Bảo mật (Chiếm 1 cột)
                        Section::make('Trạng thái & Bảo mật')
                            ->columnSpan(1)
                            ->schema([

                                // Tính năng khóa/mở tài khoản trực quan bằng nút bấm màu sắc
                                ToggleButtons::make('status')
                                    ->label('Trạng thái tài khoản')
                                    ->options([
                                        User::STATUS_ACTIVE => 'Hoạt động',
                                        User::STATUS_BLOCKED => 'Đã khóa',
                                    ])
                                    ->colors([
                                        User::STATUS_ACTIVE => 'success',
                                        User::STATUS_BLOCKED => 'danger',
                                    ])
                                    ->icons([
                                        User::STATUS_ACTIVE => 'heroicon-o-check-circle',
                                        User::STATUS_BLOCKED => 'heroicon-o-x-circle',
                                    ])
                                    ->default(User::STATUS_ACTIVE)
                                    ->required(),

                                TextInput::make('password')
                                    ->label('Mật khẩu')
                                    ->password()
                                    ->dehydrateStateUsing(fn ($state) =>
                                        filled($state) ? Hash::make($state) : null
                                    )
                                    ->dehydrated(fn ($state) => filled($state))
                                    ->required(fn ($operation) => $operation === 'create')
                                    ->helperText(fn ($operation) => $operation === 'edit' ? 'Để trống nếu không muốn đổi mật khẩu' : null),
                            ]),
                    ]),
            ])->columns(1);
    }
}
