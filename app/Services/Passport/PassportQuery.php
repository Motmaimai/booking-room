<?php

namespace App\Services\Passport;

use App\Models\Place;
use App\Models\PlaceVisit;
use App\Models\Province;
use App\Models\User;
use App\Traits\HasTravelRank;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Hộ chiếu xê dịch: con dấu tỉnh thành, cấp độ, chuỗi tuần, bộ sưu tập và sức ảnh hưởng.
 *
 * Con dấu đến từ hai nguồn: bài check-in tự đăng, và "Tôi đã đến đây" (có xác nhận GPS → `verified`).
 */
class PassportQuery
{
    use HasTravelRank;

    /**
     * @return array<string, mixed>
     */
    public function for(User $user): array
    {
        $footprints = $this->footprints($user);
        $stamps = $this->stamps($footprints);
        $totalProvinces = Province::count();
        $progress = $totalProvinces > 0 ? round($stamps->count() / $totalProvinces * 100, 1) : 0.0;

        return [
            'stamps' => $stamps->values()->all(),
            'provinces_visited' => $stamps->count(),
            'provinces_total' => $totalProvinces,
            'progress' => $progress,
            'rank' => $this->getRankTitle($progress),
            'level' => $this->getLevelData($footprints->count()),
            'places_count' => $footprints->where('verified', false)->count(),
            'visits_count' => $footprints->where('verified', true)->count(),
            // Số lần người khác đến tận nơi nhờ bài của người dùng này
            'inspired_count' => PlaceVisit::whereHas('place', fn ($q) => $q->where('user_id', $user->id))->count(),
            'streak' => $this->weeklyStreak($footprints),
            'collections' => $this->collections($stamps),
        ];
    }

    /**
     * @return Collection<int, array{province: ?Province, at: CarbonImmutable, verified: bool}>
     */
    private function footprints(User $user): Collection
    {
        $posts = Place::with('province.translations')->where('user_id', $user->id)->where('is_published', true)
            ->get(['id', 'province_id', 'created_at'])
            ->map(fn (Place $place) => ['province' => $place->province, 'at' => $place->created_at->toImmutable(), 'verified' => false]);

        $visits = PlaceVisit::with('place.province.translations')->where('user_id', $user->id)->get()
            ->map(fn (PlaceVisit $visit) => ['province' => $visit->place?->province, 'at' => $visit->created_at->toImmutable(), 'verified' => true]);

        return $posts->concat($visits)->sortBy('at')->values();
    }

    /**
     * @return Collection<string, array<string, mixed>> Con dấu theo slug tỉnh, cũ nhất trước.
     */
    private function stamps(Collection $footprints): Collection
    {
        return $footprints->filter(fn (array $f) => $f['province'] !== null)
            ->groupBy(fn (array $f) => $f['province']->slug)
            ->map(fn (Collection $group, string $slug) => [
                'slug' => $slug,
                'name' => $group[0]['province']->name,
                'first_at' => $group[0]['at']->toIso8601String(),
                'count' => $group->count(),
                'verified' => $group->contains('verified', true),
            ]);
    }

    /**
     * Số tuần liên tiếp có ít nhất một dấu chân. Tuần hiện tại chưa đi thì chuỗi vẫn được giữ.
     *
     * @return array{weeks: int, active_this_week: bool}
     */
    private function weeklyStreak(Collection $footprints): array
    {
        $weeks = $footprints->map(fn (array $f) => $f['at']->startOfWeek()->toDateString())->flip();
        $cursor = CarbonImmutable::now()->startOfWeek();
        $activeThisWeek = $weeks->has($cursor->toDateString());
        $count = 0;

        for ($cursor = $activeThisWeek ? $cursor : $cursor->subWeek(); $weeks->has($cursor->toDateString()); $cursor = $cursor->subWeek()) {
            $count++;
        }

        return ['weeks' => $count, 'active_this_week' => $activeThisWeek];
    }

    private function collections(Collection $stamps): array
    {
        return collect(config('passport.collections'))->map(fn (array $collection, string $key) => [
            'key' => $key,
            'name' => $collection['name'],
            'icon' => $collection['icon'],
            'tagline' => $collection['tagline'],
            'provinces' => $collection['provinces'],
            'done' => $stamps->only($collection['provinces'])->count(),
            'total' => count($collection['provinces']),
        ])->values()->all();
    }
}
