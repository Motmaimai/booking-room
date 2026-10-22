<?php

namespace App\Services\Community;

use App\Models\FavoriteItinerary;
use App\Models\Itinerary;
use App\Models\ItineraryComment;
use App\Models\ItineraryLike;
use App\Models\User;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Tương tác của cộng đồng với lịch trình: thích, lưu yêu thích, bình luận
 * (kèm thông báo cho người tạo lịch trình).
 */
class ItineraryEngagementService
{
    private const LIKE = [
        'title' => 'Lượt thích lịch trình ❤️',
        'match' => '%Lượt thích lịch trình%',
        'icon' => 'fa-solid fa-heart text-rose-500',
        'single' => ':actor đã thích lịch trình của bạn: ":title"',
        'group' => ':actor và những người khác đã thích lịch trình của bạn: ":title"',
    ];

    private const SAVE = [
        'title' => 'Lưu lịch trình 📌',
        'match' => 'Lưu lịch trình 📌',
        'icon' => 'fa-solid fa-bookmark text-amber-500',
        'single' => ':actor đã lưu lịch trình của bạn: ":title"',
        'group' => ':actor và những người khác đã lưu lịch trình của bạn: ":title"',
    ];

    public function __construct(private readonly ActivityNotifier $notifier)
    {
    }

    /**
     * @return bool true nếu sau thao tác người dùng đang thích lịch trình.
     */
    public function toggleLike(User $user, Itinerary $itinerary): bool
    {
        $like = ItineraryLike::where('user_id', $user->id)->where('itinerary_id', $itinerary->id)->first();

        if ($like) {
            $this->notifier->retract($itinerary->user_id, $user, self::LIKE['match'], $this->url($itinerary));
            $like->delete();

            return false;
        }

        ItineraryLike::create(['user_id' => $user->id, 'itinerary_id' => $itinerary->id]);
        $this->notifier->aggregate($itinerary->user_id, $user, self::LIKE, Str::limit($itinerary->title, 25), $this->url($itinerary));

        return true;
    }

    /**
     * @return bool true nếu sau thao tác lịch trình nằm trong mục yêu thích.
     */
    public function toggleFavorite(User $user, Itinerary $itinerary): bool
    {
        if (FavoriteItinerary::where('user_id', $user->id)->where('itinerary_id', $itinerary->id)->exists()) {
            $this->removeFavorite($user, $itinerary);

            return false;
        }

        FavoriteItinerary::create(['user_id' => $user->id, 'itinerary_id' => $itinerary->id]);
        $this->notifier->aggregate($itinerary->user_id, $user, self::SAVE, Str::limit($itinerary->title, 25), $this->url($itinerary));

        return true;
    }

    public function removeFavorite(User $user, Itinerary $itinerary): void
    {
        $this->notifier->retract($itinerary->user_id, $user, self::SAVE['match'], $this->url($itinerary));

        FavoriteItinerary::where('user_id', $user->id)->where('itinerary_id', $itinerary->id)->delete();
    }

    public function comment(User $user, Itinerary $itinerary, string $content): ItineraryComment
    {
        $content = trim($content);

        if ($content === '') {
            throw new InvalidArgumentException('Nội dung bình luận không được để trống.');
        }

        $comment = ItineraryComment::create([
            'user_id' => $user->id,
            'itinerary_id' => $itinerary->id,
            'comment' => $content,
        ]);

        $this->notifier->notify(
            $itinerary->user_id,
            $user,
            __('Thông báo mới'),
            $user->name.' '.__('đã bình luận về lịch trình của bạn: ').'"'.Str::limit($itinerary->title, 30).'"',
            'fa-regular fa-comment',
            $this->url($itinerary),
        );

        return $comment;
    }

    private function url(Itinerary $itinerary): string
    {
        return route('itinerary.detail', $itinerary->slug);
    }
}
