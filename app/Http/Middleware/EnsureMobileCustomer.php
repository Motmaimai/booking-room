<?php

namespace App\Http\Middleware;

use App\Exceptions\BusinessException;
use App\Models\User;
use App\Services\User\MobileSessionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tài khoản bị khóa hoặc đổi vai trò sau khi đăng nhập sẽ mất phiên trên app ngay ở yêu cầu kế tiếp.
 */
class EnsureMobileCustomer
{
    public function __construct(private readonly MobileSessionService $sessions) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        try {
            $this->sessions->ensureAllowed($user);
        } catch (BusinessException $e) {
            $user->tokens()->delete();

            return response()->json(['message' => $e->getMessage()], 401);
        }

        // Giữ last_seen_at đúng để người dùng app không bị gửi email "lâu rồi không gặp"
        if (! $user->last_seen_at || $user->last_seen_at->lt(now()->subMinute())) {
            User::whereKey($user->id)->update(['last_seen_at' => now()]);
        }

        return $next($request);
    }
}
