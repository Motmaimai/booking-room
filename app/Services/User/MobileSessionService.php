<?php

namespace App\Services\User;

use App\Exceptions\BusinessException;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Phiên đăng nhập của app mobile (Sanctum token). App chỉ dành cho khách check-in; chủ khách sạn dùng web.
 */
class MobileSessionService
{
    /**
     * @return User|null null nếu sai email / mật khẩu
     *
     * @throws BusinessException tài khoản đúng nhưng không được dùng app
     */
    public function authenticate(string $email, string $password): ?User
    {
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            return null;
        }

        $this->ensureAllowed($user);

        return $user;
    }

    public function issueToken(User $user, string $deviceName): string
    {
        return $user->createToken($deviceName, ['*'], now()->addDays(config('passport.token_days')))->plainTextToken;
    }

    /**
     * @throws BusinessException
     */
    public function ensureAllowed(User $user): void
    {
        if ($user->status !== User::STATUS_ACTIVE) {
            throw new BusinessException('Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên để giải quyết.');
        }

        if (! $user->hasRole(User::ROLE_USER)) {
            throw new BusinessException('App Checkin Nào dành cho khách check-in. Tài khoản đối tác vui lòng quản lý trên web bằng máy tính.');
        }
    }
}
