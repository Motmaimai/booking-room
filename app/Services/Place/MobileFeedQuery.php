<?php

namespace App\Services\Place;

use App\Models\Place;
use App\Models\User;
use App\Services\Map\CoordinateValidator;
use App\Services\Map\GeoDistance;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\Paginator as SimplePaginator;
use Illuminate\Support\Collection;

/**
 * Bảng tin địa điểm cho app mobile: mới nhất, gần tôi, đang theo dõi, đã lưu và gợi ý "Đi đâu giờ?".
 * Trạng thái của người xem (đã thích / đã lưu / đã đến) được nạp cùng truy vấn, không N+1.
 */
class MobileFeedQuery
{
    private const PER_PAGE = 10;

    /** Số ứng viên tối đa được tính khoảng cách trong một khung */
    private const MAX_CANDIDATES = 500;

    public function __construct(private readonly CoordinateValidator $coordinates) {}

    /**
     * @param  array{province_id?: ?string, category_id?: ?string, q?: ?string}  $filters
     */
    public function latest(?User $viewer, array $filters = []): Paginator
    {
        return $this->filtered($viewer, $filters)->latest()->orderByDesc('places.id')->simplePaginate(self::PER_PAGE);
    }

    /**
     * @param  array{province_id?: ?string, category_id?: ?string, q?: ?string}  $filters
     */
    public function following(User $viewer, array $filters = []): Paginator
    {
        return $this->filtered($viewer, $filters)
            ->whereIn('user_id', $viewer->following()->select('users.id'))
            ->latest()->orderByDesc('places.id')->simplePaginate(self::PER_PAGE);
    }

    public function savedBy(User $viewer): Paginator
    {
        return $this->filtered($viewer)
            ->whereHas('favoritePlaces', fn (Builder $q) => $q->where('user_id', $viewer->id))
            ->latest()->orderByDesc('places.id')->simplePaginate(self::PER_PAGE);
    }

    public function byAuthor(?User $viewer, User $author): Paginator
    {
        return $this->filtered($viewer)->where('user_id', $author->id)
            ->latest()->orderByDesc('places.id')->simplePaginate(self::PER_PAGE);
    }

    /**
     * Gần nhất trước. Mỗi địa điểm có thêm thuộc tính `distance_m`.
     *
     * @param  array{province_id?: ?string, category_id?: ?string, q?: ?string}  $filters
     */
    public function nearby(?User $viewer, float $lat, float $lng, float $radiusKm, array $filters = []): Paginator
    {
        $page = SimplePaginator::resolveCurrentPage();
        $distances = $this->distances($lat, $lng, $radiusKm, $filters);
        $slice = $distances->slice(($page - 1) * self::PER_PAGE, self::PER_PAGE + 1);

        return new SimplePaginator($this->hydrate($viewer, $slice), self::PER_PAGE, $page);
    }

    /**
     * "Đi đâu giờ?": vài gợi ý ngẫu nhiên quanh đây mà người dùng chưa từng đến.
     *
     * @return Collection<int, Place>
     */
    public function suggest(User $viewer, float $lat, float $lng, float $radiusKm, ?string $categoryId = null, int $limit = 3): Collection
    {
        $distances = $this->distances($lat, $lng, $radiusKm, ['category_id' => $categoryId], fn (Builder $q) => $q
            ->where('user_id', '!=', $viewer->id)
            ->whereDoesntHave('visits', fn (Builder $visits) => $visits->where('user_id', $viewer->id)));

        $picked = $distances->isEmpty() ? $distances : $distances->only($distances->keys()->shuffle()->take($limit)->all());

        return $this->hydrate($viewer, $picked);
    }

    public function find(?User $viewer, string $slugOrId): ?Place
    {
        return $this->withViewerState(Place::query(), $viewer)
            ->where(fn (Builder $q) => $q->where('slug', $slugOrId)->orWhere('id', $slugOrId))
            ->where(fn (Builder $q) => $q->where('is_published', true)
                ->when($viewer, fn (Builder $own) => $own->orWhere('user_id', $viewer->id)))
            ->first();
    }

    /**
     * @return Collection<string, int> Khoảng cách (mét) theo id địa điểm, gần nhất trước.
     */
    private function distances(float $lat, float $lng, float $radiusKm, array $filters, ?callable $scope = null): Collection
    {
        $box = GeoDistance::boundingBox($lat, $lng, $radiusKm);
        $query = $this->applyFilters(Place::query()->where('is_published', true), $filters)
            ->whereBetween('places.lat', [$box['south'], $box['north']])
            ->whereBetween('places.lng', [$box['west'], $box['east']]);
        $this->coordinates->scopeMappable($query);
        if ($scope) {
            $scope($query);
        }

        return $query->latest()->limit(self::MAX_CANDIDATES)->get(['id', 'lat', 'lng'])
            ->mapWithKeys(fn (Place $place) => [
                $place->id => (int) round(GeoDistance::meters($lat, $lng, (float) $place->lat, (float) $place->lng)),
            ])
            ->filter(fn (int $meters) => $meters <= $radiusKm * 1000)
            ->sort();
    }

    /**
     * @param  Collection<string, int>  $distances
     * @return Collection<int, Place>
     */
    private function hydrate(?User $viewer, Collection $distances): Collection
    {
        $places = $this->withViewerState(Place::query(), $viewer)->whereKey($distances->keys()->all())->get()->keyBy('id');

        return $distances->map(fn (int $meters, string $id) => $places->get($id)?->setAttribute('distance_m', $meters))
            ->filter()->values();
    }

    private function filtered(?User $viewer, array $filters = []): Builder
    {
        return $this->applyFilters($this->withViewerState(Place::query(), $viewer)->where('is_published', true), $filters);
    }

    private function applyFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['province_id'] ?? null, fn (Builder $q, $id) => $q->where('province_id', $id))
            ->when($filters['category_id'] ?? null, fn (Builder $q, $id) => $q->where('category_id', $id))
            ->when($filters['q'] ?? null, fn (Builder $q, $term) => $q->where(
                fn (Builder $any) => $any->where('title', 'like', "%$term%")->orWhere('address', 'like', "%$term%")
            ));
    }

    private function withViewerState(Builder $query, ?User $viewer): Builder
    {
        $mine = fn (Builder $q) => $q->where('user_id', $viewer?->id);

        return $query
            ->with(['user', 'images', 'province.translations', 'category.translations'])
            ->withCount(['likes', 'comments', 'visits'])
            ->when($viewer, fn (Builder $q) => $q->withExists([
                'likes as liked' => $mine,
                'favoritePlaces as saved' => $mine,
                'visits as visited' => $mine,
            ]));
    }
}
