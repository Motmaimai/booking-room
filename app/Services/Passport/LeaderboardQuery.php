<?php

namespace App\Services\Passport;

use App\Models\Place;
use App\Models\PlaceVisit;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Bảng xếp hạng theo điểm xê dịch (đăng địa điểm mới + đóng dấu), không tính lượt thích.
 */
class LeaderboardQuery
{
    /**
     * @return Collection<int, array{user: User, points: int, places: int, visits: int}>
     */
    public function top(?string $provinceId = null, ?CarbonInterface $since = null, int $limit = 20): Collection
    {
        $places = Place::query()->where('is_published', true)
            ->when($provinceId, fn ($q) => $q->where('province_id', $provinceId))
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since))
            ->groupBy('user_id')->selectRaw('user_id, COUNT(*) as total')->pluck('total', 'user_id');

        $visits = PlaceVisit::query()
            ->when($provinceId, fn ($q) => $q->whereHas('place', fn ($place) => $place->where('province_id', $provinceId)))
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since))
            ->groupBy('user_id')->selectRaw('user_id, COUNT(*) as total')->pluck('total', 'user_id');

        $weights = config('passport.points');
        $points = $places->keys()->merge($visits->keys())->unique()
            ->mapWithKeys(fn (string $id) => [$id => $places->get($id, 0) * $weights['place'] + $visits->get($id, 0) * $weights['visit']])
            ->sortDesc();

        // Lấy dư một ít để bù cho tài khoản bị khóa
        $users = User::whereKey($points->keys()->take($limit * 2)->all())->where('status', User::STATUS_ACTIVE)->get()->keyBy('id');

        return $points->only($users->keys()->all())->take($limit)
            ->map(fn (int $score, string $id) => [
                'user' => $users[$id],
                'points' => $score,
                'places' => (int) $places->get($id, 0),
                'visits' => (int) $visits->get($id, 0),
            ])->values();
    }

    /** Người am hiểu nhất một tỉnh; null khi chưa ai đủ điểm. */
    public function localGuide(string $provinceId): ?User
    {
        $first = $this->top($provinceId, limit: 1)->first();

        return $first && $first['points'] >= config('passport.local_guide_min_points') ? $first['user'] : null;
    }
}
