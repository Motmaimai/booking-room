<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mobile\FeedRequest;
use App\Http\Requests\Mobile\StampVisitRequest;
use App\Http\Requests\Mobile\StorePlaceRequest;
use App\Http\Resources\Mobile\CommentResource;
use App\Http\Resources\Mobile\PlaceResource;
use App\Models\Place;
use App\Models\User;
use App\Services\Community\PlaceEngagementService;
use App\Services\Community\PlaceVisitService;
use App\Services\Passport\PassportQuery;
use App\Services\Place\MobileFeedQuery;
use App\Services\Place\PlaceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PlaceController extends Controller
{
    private const DEFAULT_RADIUS_KM = 50;

    public function __construct(private readonly MobileFeedQuery $feed) {}

    public function index(FeedRequest $request): AnonymousResourceCollection
    {
        $viewer = $this->viewer($request);
        $filters = $request->filters();
        $scope = $request->validated('scope') ?? 'latest';
        abort_if($scope === 'following' && ! $viewer, 401);

        return PlaceResource::collection(match ($scope) {
            'nearby' => $this->feed->nearby($viewer, (float) $request->validated('lat'), (float) $request->validated('lng'),
                (float) ($request->validated('radius_km') ?? self::DEFAULT_RADIUS_KM), $filters),
            'following' => $this->feed->following($viewer, $filters),
            default => $this->feed->latest($viewer, $filters),
        });
    }

    public function suggest(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'radius_km' => ['required', 'numeric', 'between:1,200'],
            'category_id' => ['nullable', 'string', 'exists:categories,id'],
        ]);

        return PlaceResource::collection($this->feed->suggest(
            $request->user(), (float) $data['lat'], (float) $data['lng'], (float) $data['radius_km'], $data['category_id'] ?? null,
        ));
    }

    public function show(Request $request, string $place): PlaceResource
    {
        $found = $this->visible($request, $place);
        // Query builder để không kích hoạt observer / xóa cache bản đồ mỗi lượt xem
        Place::whereKey($found->id)->toBase()->increment('views');

        return new PlaceResource($found);
    }

    public function store(StorePlaceRequest $request, PlaceService $places, PassportQuery $passports): JsonResponse
    {
        $user = $request->user();
        $before = $passports->for($user);
        $place = $places->create($user, $request->safe()->except('images'), array_values($request->file('images')));

        return $this->stamped($request, $place, $before, $passports);
    }

    public function destroy(Place $place, PlaceService $places): JsonResponse
    {
        Gate::authorize('delete', $place);
        $places->delete($place);

        return response()->json(status: 204);
    }

    public function like(Request $request, string $place, PlaceEngagementService $engagement): JsonResponse
    {
        $found = $this->visible($request, $place);
        $liked = $engagement->toggleLike($request->user(), $found);

        return response()->json(['liked' => $liked, 'likes' => $found->likes()->count()]);
    }

    public function save(Request $request, string $place, PlaceEngagementService $engagement): JsonResponse
    {
        return response()->json(['saved' => $engagement->toggleFavorite($request->user(), $this->visible($request, $place))]);
    }

    public function comments(Request $request, string $place): AnonymousResourceCollection
    {
        return CommentResource::collection($this->visible($request, $place)->comments()->with('user')->simplePaginate(20));
    }

    public function comment(Request $request, string $place, PlaceEngagementService $engagement): JsonResponse
    {
        $data = $request->validate(['content' => ['required', 'string', 'min:3', 'max:1000']], [
            'content.required' => 'Viết gì đó trước khi gửi nhé.',
            'content.min' => 'Bình luận cần ít nhất 3 ký tự.',
        ]);
        $comment = $engagement->comment($request->user(), $this->visible($request, $place), $data['content']);

        return (new CommentResource($comment->load('user')))->response()->setStatusCode(201);
    }

    public function visits(Request $request, string $place): AnonymousResourceCollection
    {
        return CommentResource::collection($this->visible($request, $place)->visits()->with('user')->simplePaginate(20));
    }

    public function stamp(StampVisitRequest $request, string $place, PlaceVisitService $visits, PassportQuery $passports): JsonResponse
    {
        $found = $this->visible($request, $place);
        $before = $passports->for($request->user());

        try {
            $visits->stamp($request->user(), $found, $request->position());
        } catch (BusinessException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return $this->stamped($request, $found, $before, $passports);
    }

    /** Kết quả đóng dấu: app dùng để diễn hoạt cảnh con dấu và báo tỉnh mới / bộ sưu tập vừa hoàn thành. */
    private function stamped(Request $request, Place $place, array $before, PassportQuery $passports): JsonResponse
    {
        $after = $passports->for($request->user());
        $completedBefore = collect($before['collections'])->filter(fn ($c) => $c['done'] === $c['total'])->pluck('key');

        return response()->json([
            'place' => new PlaceResource($this->feed->find($request->user(), $place->id)),
            'new_province' => $after['provinces_visited'] > $before['provinces_visited'],
            'completed_collections' => collect($after['collections'])
                ->filter(fn ($c) => $c['done'] === $c['total'] && ! $completedBefore->contains($c['key']))->values(),
            'provinces_visited' => $after['provinces_visited'],
            'provinces_total' => $after['provinces_total'],
            'streak' => $after['streak'],
        ], 201);
    }

    private function visible(Request $request, string $slugOrId): Place
    {
        return $this->feed->find($this->viewer($request), $slugOrId) ?? abort(404);
    }

    private function viewer(Request $request): ?User
    {
        return $request->user('sanctum');
    }
}
