<?php

namespace App\Services\User;

use App\Models\Hotel;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Đăng ký tài khoản mới: khách check-in hoặc chủ khách sạn (kèm hồ sơ khách sạn chờ duyệt).
 */
class RegistrationService
{
    public function __construct(private readonly Dispatcher $events)
    {
    }

    /**
     * @param  array{name: string, email: string, password: string, role: string, hotel_name?: ?string, hotel_phone?: ?string, address?: ?string}  $data
     */
    public function register(array $data): User
    {
        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'status' => 'active',
            ]);

            $user->assignRole($data['role']);

            if ($data['role'] === User::ROLE_HOTEL_OWNER) {
                // Khách sạn mới tạo ở trạng thái chưa kích hoạt, chờ quản trị viên duyệt
                Hotel::create([
                    'owner_id' => $user->id,
                    'name' => $data['hotel_name'],
                    'slug' => Str::slug($data['hotel_name']).'-'.Str::random(5),
                    'phone' => $data['hotel_phone'] ?? null,
                    'address' => $data['address'] ?? null,
                    'is_active' => false,
                ]);
            }

            return $user;
        });

        $this->events->dispatch(new Registered($user));

        return $user;
    }
}
