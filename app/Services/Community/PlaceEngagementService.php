<?php

namespace App\Services\Community;

use App\Models\FavoritePlace;
use App\Models\Place;
use App\Models\PlaceComment;
use App\Models\PlaceLike;
use App\Models\User;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Tương tác của cộng đồng với địa điểm check-in: thích, lưu yêu thích, bình luận
 * (kèm thông báo cho chủ bài viết).
 */
class PlaceEngagementService
{
    private const LIKE = [
        'title' => 'Lượt thích mới ❤️',
        'match' => '%Lượt thích mới%',
        'icon' => 'fa-solid fa-heart text-rose-500',
        'single' => ':actor đã thích bài viết của bạn: ":title"',
        'group' => ':actor và những người khác đã thích bài viết của bạn: ":title"',
    ];

    private const SAVE = [
        'title' => 'Lưu địa điểm mới 📌',
        'match' => '%Lưu địa điểm%',
        'icon' => 'fa-solid fa-bookmark text-amber-500',
        'single' => ':actor đã lưu địa điểm của bạn: ":title"',
        'group' => ':actor và những người khác đã lưu địa điểm của bạn: ":title"',
    ];

    public function __construct(private readonly ActivityNotifier $notifier)
    {
    }

    /**
     * @return bool true nếu sau thao tác người dùng đang thích địa điểm.
     */
    public function toggleLike(User $user, Place $place): bool
    {
        $like = PlaceLike::where('user_id', $user->id)->where('place_id', $place->id)->first();

        if ($like) {
            $this->notifier->retract($place->user_id, $user, self::LIKE['match'], $this->url($place));
            $like->delete();

            return false;
        }

        PlaceLike::create(['user_id' => $user->id, 'place_id' => $place->id]);
        $this->notifier->aggregate($place->user_id, $user, self::LIKE, Str::limit($place->title, 25), $this->url($place));

        return true;
    }

    /**
     * @return bool true nếu sau thao tác địa điểm nằm trong mục yêu thích.
     */
    public function toggleFavorite(User $user, Place $place): bool
    {
        if (FavoritePlace::where('user_id', $user->id)->where('place_id', $place->id)->exists()) {
            $this->removeFavorite($user, $place);

            return false;
        }

        FavoritePlace::create(['user_id' => $user->id, 'place_id' => $place->id]);
        $this->notifier->aggregate($place->user_id, $user, self::SAVE, Str::limit($place->title, 25), $this->url($place));

        return true;
    }

    public function removeFavorite(User $user, Place $place): void
    {
        $this->notifier->retract($place->user_id, $user, self::SAVE['match'], $this->url($place));

        FavoritePlace::where('user_id', $user->id)->where('place_id', $place->id)->delete();
    }

    public function comment(User $user, Place $place, string $content): PlaceComment
    {
        $content = trim($content);

        if ($content === '') {
            throw new InvalidArgumentException('Nội dung bình luận không được để trống.');
        }

        $comment = PlaceComment::create([
            'user_id' => $user->id,
            'place_id' => $place->id,
            'content' => $content,
        ]);

        $this->notifier->notify(
            $place->user_id,
            $user,
            __('Thông báo mới'),
            $user->name.' '.__('đã bình luận về bài viết của bạn: ').'"'.Str::limit($place->title, 30).'"',
            'fa-regular fa-comment',
            $this->url($place),
        );

        return $comment;
    }

    private function url(Place $place): string
    {
        return route('place.detail', ['slug' => $place->slug]);
    }
}
