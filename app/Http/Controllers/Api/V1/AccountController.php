<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mobile\UpdateProfileRequest;
use App\Http\Resources\Mobile\NotificationResource;
use App\Http\Resources\Mobile\PlaceResource;
use App\Http\Resources\Mobile\UserSummaryResource;
use App\Models\User;
use App\Services\Notification\UserNotificationService;
use App\Services\Place\MobileFeedQuery;
use App\Services\User\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

/**
 * Tài khoản của chính người dùng: hồ sơ, địa điểm đã lưu, thông báo, xóa tài khoản.
 */
class AccountController extends Controller
{
    public function show(Request $request, UserNotificationService $notifications): JsonResponse
    {
        return $this->profile($request->user(), $notifications);
    }

    public function update(UpdateProfileRequest $request, ProfileService $profiles, UserNotificationService $notifications): JsonResponse
    {
        $user = $profiles->update($request->user(), $request->safe()->only(['name', 'bio']), $request->file('avatar'));

        return $this->profile($user, $notifications);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->validate(
            ['password' => ['required', 'current_password:sanctum']],
            ['password.current_password' => 'Mật khẩu chưa đúng.'],
        );

        $user = $request->user();
        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->delete();
        });

        return response()->json(status: 204);
    }

    public function saved(Request $request, MobileFeedQuery $feed): AnonymousResourceCollection
    {
        return PlaceResource::collection($feed->savedBy($request->user()));
    }

    public function notifications(Request $request, UserNotificationService $notifications): AnonymousResourceCollection
    {
        return NotificationResource::collection($notifications->paginate($request->user(), 20));
    }

    public function readNotification(Request $request, string $notification, UserNotificationService $notifications): JsonResponse
    {
        abort_unless($notifications->markAsRead($request->user(), $notification) !== null, 404);

        return response()->json(status: 204);
    }

    private function profile(User $user, UserNotificationService $notifications): JsonResponse
    {
        return response()->json([
            ...(new UserSummaryResource($user))->resolve(),
            'email' => $user->email,
            'bio' => $user->bio,
            'unread' => $notifications->unreadCount($user),
        ]);
    }
}
