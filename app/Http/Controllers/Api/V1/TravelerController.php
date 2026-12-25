<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\PlaceResource;
use App\Http\Resources\Mobile\UserSummaryResource;
use App\Models\User;
use App\Services\Community\FollowService;
use App\Services\Passport\LeaderboardQuery;
use App\Services\Passport\PassportQuery;
use App\Services\Place\MobileFeedQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Hồ sơ công khai, hộ chiếu, theo dõi và bảng xếp hạng của người xê dịch.
 */
class TravelerController extends Controller
{
    public function show(Request $request, string $user, PassportQuery $passports): JsonResponse
    {
        $traveler = $this->traveler($user);
        $viewer = $request->user('sanctum');

        return response()->json([
            'user' => [...(new UserSummaryResource($traveler))->resolve(), 'bio' => $traveler->bio],
            'followers' => $traveler->followers()->count(),
            'following' => $traveler->following()->count(),
            'is_me' => $viewer?->is($traveler) ?? false,
            'is_following' => $viewer ? $viewer->following()->whereKey($traveler->id)->exists() : false,
            'passport' => $passports->for($traveler),
        ]);
    }

    public function places(Request $request, string $user, MobileFeedQuery $feed): AnonymousResourceCollection
    {
        return PlaceResource::collection($feed->byAuthor($request->user('sanctum'), $this->traveler($user)));
    }

    public function follow(Request $request, string $user, FollowService $follows): JsonResponse
    {
        $traveler = $this->traveler($user);

        try {
            $following = $follows->toggle($request->user(), $traveler);
        } catch (BusinessException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['is_following' => $following, 'followers' => $traveler->followers()->count()]);
    }

    public function leaderboard(Request $request, LeaderboardQuery $leaderboard): JsonResponse
    {
        $data = $request->validate([
            'province_id' => ['nullable', 'string', 'exists:provinces,id'],
            'period' => ['nullable', 'in:month,all'],
        ]);
        $provinceId = $data['province_id'] ?? null;
        $guide = $provinceId ? $leaderboard->localGuide($provinceId) : null;

        return response()->json([
            'local_guide' => $guide ? new UserSummaryResource($guide) : null,
            'items' => $leaderboard->top($provinceId, ($data['period'] ?? 'all') === 'month' ? now()->startOfMonth() : null)
                ->map(fn (array $row) => [...$row, 'user' => new UserSummaryResource($row['user'])]),
        ]);
    }

    private function traveler(string $id): User
    {
        return User::where('status', User::STATUS_ACTIVE)->findOrFail($id);
    }
}
