<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mobile\LoginRequest;
use App\Http\Requests\Mobile\RegisterRequest;
use App\Http\Resources\Mobile\UserSummaryResource;
use App\Models\User;
use App\Services\User\MobileSessionService;
use App\Services\User\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private readonly MobileSessionService $sessions) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $request->ensureIsNotRateLimited();

        try {
            $user = $this->sessions->authenticate($request->validated('email'), $request->validated('password'));
        } catch (BusinessException $e) {
            throw ValidationException::withMessages(['email' => $e->getMessage()]);
        }

        if (! $user) {
            RateLimiter::hit($request->throttleKey());

            throw ValidationException::withMessages(['email' => 'Email hoặc mật khẩu chưa đúng.']);
        }

        RateLimiter::clear($request->throttleKey());

        return $this->session($user, $request->validated('device_name'));
    }

    public function register(RegisterRequest $request, RegistrationService $registration): JsonResponse
    {
        $user = $registration->register($request->safe()->only(['name', 'email', 'password', 'role']));

        return $this->session($user, $request->validated('device_name'), 201);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(status: 204);
    }

    private function session(User $user, string $deviceName, int $status = 200): JsonResponse
    {
        return response()->json([
            'token' => $this->sessions->issueToken($user, $deviceName),
            'user' => new UserSummaryResource($user),
        ], $status);
    }
}
