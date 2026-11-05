<?php

namespace App\Services\Telegram\Messages;

use App\Models\Itinerary;
use App\Models\Place;
use App\Services\Telegram\TelegramChannel;
use App\Services\Telegram\TelegramFormat as F;
use App\Services\Telegram\TelegramLinks;
use App\Services\Telegram\TelegramMessage;

/**
 * Hoạt động cộng đồng check-in. Trên CheckinNao, "check-in" chính là bài đăng địa điểm (Place) kèm ảnh,
 * còn "bài viết" dài là Lịch trình (Itinerary).
 */
class CommunityMessages
{
    public function newCheckin(Place $place): TelegramMessage
    {
        $place->loadMissing(['user', 'province.translations', 'category.translations', 'images']);

        $html = F::lines([
            F::title('📍', 'Check-in / địa điểm mới'),
            '',
            ['👤 Người dùng:', $place->user?->name],
            ['🆔 User ID:', $place->user_id],
            '',
            ['📌 Địa điểm:', $place->title],
            ['📍 Khu vực:', $place->province?->name],
            ['🏷️ Danh mục:', $place->category?->name],
            ['🗺️ Địa chỉ:', F::excerpt($place->address, 120)],
            ['📝 Nội dung:', F::excerpt($place->description)],
            ['📷 Hình ảnh:', $place->images->count() ? 'Có '.$place->images->count().' ảnh đính kèm' : 'Không có ảnh'],
            ['📌 Trạng thái:', $place->is_published ? 'Đã hiển thị công khai' : 'Đang ẩn'],
            '',
            ['🕒 Thời gian:', F::date($place->created_at, 'H:i d/m/Y')],
        ]);

        return new TelegramMessage(TelegramChannel::SOCIAL, 'place.created', $html, F::buttons([
            F::button('🔍 Xem check-in', TelegramLinks::route('place.detail', $place->slug)),
            F::button('⚙️ Mở quản trị', TelegramLinks::admin('place', $place->id)),
        ]), "place.created:{$place->id}");
    }

    public function newItinerary(Itinerary $itinerary): TelegramMessage
    {
        $itinerary->loadMissing(['user', 'days']);
        $photos = $itinerary->days->sum(fn ($day) => collect($day->activities ?? [])
            ->sum(fn ($activity) => is_array($activity['thumbnail'] ?? null) ? count($activity['thumbnail']) : 0));

        $html = F::lines([
            F::title('📝', 'Bài viết lịch trình mới'),
            '',
            ['👤 Tác giả:', $itinerary->user?->name],
            ['📌 Tiêu đề:', $itinerary->title],
            ['🗓️ Số ngày:', $itinerary->total_days],
            ['📝 Tóm tắt:', F::excerpt($itinerary->description)],
            ['📷 Hình ảnh:', ($photos + ($itinerary->thumbnail ? 1 : 0)).' ảnh'],
            '',
            ['📅 Thời gian:', F::date($itinerary->created_at, 'H:i d/m/Y')],
        ]);

        return new TelegramMessage(TelegramChannel::SOCIAL, 'itinerary.created', $html, F::buttons([
            F::button('🔍 Xem lịch trình', TelegramLinks::route('itinerary.detail', $itinerary->slug)),
            F::button('⚙️ Mở quản trị', TelegramLinks::admin('itinerary', $itinerary->id)),
        ]), "itinerary.created:{$itinerary->id}");
    }

    /**
     * Quản trị viên ẩn / hiện lại bài check-in (CheckinNao chưa có chức năng báo cáo vi phạm).
     */
    public function placeVisibilityChanged(Place $place, string $actor): TelegramMessage
    {
        $place->loadMissing('user');
        $hidden = ! $place->is_published;

        $html = F::lines([
            F::title($hidden ? '🚫' : '♻️', $hidden ? 'Nội dung bị ẩn' : 'Nội dung được hiển thị lại'),
            '',
            '📌 Loại nội dung: Check-in / địa điểm',
            ['🆔 Content ID:', $place->id],
            ['📌 Tiêu đề:', $place->title],
            ['👤 Người đăng:', $place->user?->name],
            ['👨‍💼 Thực hiện bởi:', $actor],
            ['🕒 Thời gian:', F::now()],
        ]);

        return new TelegramMessage(TelegramChannel::SOCIAL, 'place.visibility', $html, F::buttons([
            F::button('🔍 Xem nội dung', TelegramLinks::route('place.detail', $place->slug)),
            F::button('⚙️ Mở quản trị', TelegramLinks::admin('place', $place->id)),
        ]), 'place.visibility:'.$place->id.':'.(int) $place->is_published.':'.now()->format('YmdHi'));
    }

    /**
     * Tổng hợp tương tác (thích, bình luận, lưu) theo khoảng thời gian thay vì báo từng lượt.
     *
     * @param  array{from: string, to: string, counts: array<string, int>, top: array<int, array{title: string, total: int}>}  $digest
     */
    public function engagementDigest(array $digest): TelegramMessage
    {
        $labels = [
            'place_likes' => '❤️ Lượt thích check-in',
            'place_comments' => '💬 Bình luận check-in',
            'favorite_places' => '📌 Lượt lưu check-in',
            'itinerary_likes' => '❤️ Lượt thích lịch trình',
            'itinerary_comments' => '💬 Bình luận lịch trình',
            'favorite_itineraries' => '📌 Lượt lưu lịch trình',
        ];

        $html = F::lines([
            F::title('📊', 'Tổng hợp tương tác cộng đồng'),
            '',
            ['🕒 Khoảng:', $digest['from'].' → '.$digest['to']],
            '',
            ...collect($labels)->map(fn ($label, $key) => ($digest['counts'][$key] ?? 0) > 0 ? [$label.':', $digest['counts'][$key]] : null)->values()->all(),
            $digest['top'] ? F::section('🔥 Nổi bật') : null,
            ...array_map(fn ($row) => '• '.F::e($row['title']).' — '.$row['total'].' tương tác', $digest['top']),
        ]);

        return new TelegramMessage(TelegramChannel::SOCIAL, 'community.digest', $html, F::buttons([
            F::button('📈 Mở tổng quan', TelegramLinks::dashboard()),
        ]), 'community.digest:'.$digest['to']);
    }
}
