<?php

namespace App\Services\Telegram\Messages;

use App\Models\Hotel;
use App\Models\Review;
use App\Models\RoomType;
use App\Services\Telegram\TelegramChannel;
use App\Services\Telegram\TelegramFormat as F;
use App\Services\Telegram\TelegramLinks;
use App\Services\Telegram\TelegramMessage;

/**
 * Cơ sở lưu trú, hạng phòng, đánh giá. Khách sạn tự đăng ký ở trạng thái chưa kích hoạt;
 * quản trị viên kích hoạt bằng công tắc "is_active" trong Filament (đó chính là bước duyệt).
 */
class HotelMessages
{
    private const FIELD_LABELS = [
        'name' => 'Tên', 'address' => 'Địa chỉ', 'district' => 'Quận / huyện', 'province_id' => 'Tỉnh / thành',
        'phone' => 'Điện thoại', 'email' => 'Email', 'star_rating' => 'Hạng sao',
        'checkin_time' => 'Giờ nhận phòng', 'checkout_time' => 'Giờ trả phòng',
        'base_price' => 'Giá cơ bản', 'quantity' => 'Số lượng phòng', 'is_active' => 'Đang mở bán',
        'max_adults' => 'Người lớn tối đa', 'max_children' => 'Trẻ em tối đa',
    ];

    public function registered(Hotel $hotel): TelegramMessage
    {
        $hotel->loadMissing(['owner', 'province.translations', 'roomTypes']);

        $html = F::lines([
            F::title('🏨', 'Khách sạn / cơ sở lưu trú mới'),
            '',
            ['🏨 Tên:', $hotel->name],
            ['👤 Chủ cơ sở:', $hotel->owner?->name],
            ['📧 Email:', $hotel->email ?: $hotel->owner?->email],
            ['📞 Điện thoại:', $hotel->phone],
            ['📍 Địa chỉ:', collect([$hotel->address, $hotel->district, $hotel->province?->name])->filter()->implode(', ')],
            ['🛏️ Số lượng phòng:', $hotel->roomTypes->sum('quantity') ?: 'Chưa khai báo'],
            '',
            ['📌 Trạng thái:', $hotel->is_active ? 'Đang hoạt động' : 'Chờ duyệt (chưa kích hoạt)'],
            ['🕒 Thời gian:', F::date($hotel->created_at, 'H:i d/m/Y')],
        ]);

        return new TelegramMessage(TelegramChannel::HOTEL, 'hotel.created', $html, $this->buttons($hotel), "hotel.created:{$hotel->id}");
    }

    public function activationChanged(Hotel $hotel, string $actor): TelegramMessage
    {
        $hotel->loadMissing('owner');

        $html = F::lines([
            $hotel->is_active ? F::title('✅', 'Khách sạn được kích hoạt') : F::title('⛔', 'Khách sạn bị tạm ngừng'),
            '',
            ['🏨 Tên:', $hotel->name],
            ['👤 Chủ cơ sở:', $hotel->owner?->name],
            ['👨‍💼 Thực hiện bởi:', $actor],
            ['🕒 Thời gian:', F::now()],
        ]);

        return new TelegramMessage(TelegramChannel::HOTEL, $hotel->is_active ? 'hotel.activated' : 'hotel.deactivated', $html, $this->buttons($hotel),
            'hotel.active:'.$hotel->id.':'.(int) $hotel->is_active.':'.now()->format('YmdHi'));
    }

    /**
     * @param  array<string, array{0: mixed, 1: mixed}>  $changes  [field => [cũ, mới]]
     */
    public function profileUpdated(Hotel $hotel, array $changes, string $actor): TelegramMessage
    {
        $html = F::lines([
            F::title('✏️', 'Khách sạn cập nhật thông tin'),
            '',
            ['🏨 Khách sạn:', $hotel->name],
            ...$this->changeLines($changes),
            ['👨‍💼 Thực hiện bởi:', $actor],
            ['🕒 Thời gian:', F::now()],
        ]);

        return new TelegramMessage(TelegramChannel::HOTEL, 'hotel.updated', $html, $this->buttons($hotel),
            'hotel.updated:'.$hotel->id.':'.md5(json_encode($changes)));
    }

    public function roomTypeCreated(RoomType $roomType, string $actor): TelegramMessage
    {
        $roomType->loadMissing('hotel');

        $html = F::lines([
            F::title('🛏️', 'Hạng phòng mới'),
            '',
            ['🏨 Khách sạn:', $roomType->hotel?->name],
            ['🛏️ Hạng phòng:', $roomType->name],
            ['💰 Giá cơ bản:', F::money($roomType->base_price)],
            ['🔢 Số lượng phòng:', $roomType->quantity],
            ['👥 Sức chứa:', $roomType->max_adults.' người lớn'.($roomType->max_children ? ', '.$roomType->max_children.' trẻ em' : '')],
            ['👨‍💼 Thực hiện bởi:', $actor],
        ]);

        return new TelegramMessage(TelegramChannel::HOTEL, 'room_type.created', $html, $this->roomButtons($roomType), "room_type.created:{$roomType->id}");
    }

    /**
     * @param  array<string, array{0: mixed, 1: mixed}>  $changes
     */
    public function roomTypeUpdated(RoomType $roomType, array $changes, string $actor): TelegramMessage
    {
        $roomType->loadMissing('hotel');

        $html = F::lines([
            F::title('🔧', 'Cập nhật hạng phòng'),
            '',
            ['🏨 Khách sạn:', $roomType->hotel?->name],
            ['🛏️ Hạng phòng:', $roomType->name],
            ...$this->changeLines($changes),
            ['👨‍💼 Thực hiện bởi:', $actor],
        ]);

        return new TelegramMessage(TelegramChannel::HOTEL, 'room_type.updated', $html, $this->roomButtons($roomType),
            'room_type.updated:'.$roomType->id.':'.md5(json_encode($changes)));
    }

    /**
     * Giá theo thứ trong tuần thay đổi — gom các dòng giá của cùng một lần lưu thành một tin.
     */
    public function weeklyPricesUpdated(RoomType $roomType, string $actor): TelegramMessage
    {
        $roomType->loadMissing(['hotel', 'prices']);
        $days = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];

        $html = F::lines([
            F::title('💲', 'Cập nhật giá phòng theo ngày'),
            '',
            ['🏨 Khách sạn:', $roomType->hotel?->name],
            ['🛏️ Hạng phòng:', $roomType->name],
            ['💰 Giá cơ bản:', F::money($roomType->base_price)],
            ...$roomType->prices->sortBy('day_of_week')->map(fn ($p) => ['• '.($days[$p->day_of_week] ?? $p->day_of_week).':', F::money($p->price)])->values()->all(),
            ['👨‍💼 Thực hiện bởi:', $actor],
        ]);

        return new TelegramMessage(TelegramChannel::HOTEL, 'room_type.prices', $html, $this->roomButtons($roomType),
            'room_type.prices:'.$roomType->id, 120);
    }

    public function reviewCreated(Review $review): TelegramMessage
    {
        $review->loadMissing(['hotel', 'user', 'images']);

        $html = F::lines([
            F::title($review->rating <= 2 ? '😟' : '⭐', $review->rating <= 2 ? 'Đánh giá thấp cho khách sạn' : 'Đánh giá khách sạn mới'),
            '',
            ['🏨 Khách sạn:', $review->hotel?->name],
            ['👤 Người đánh giá:', $review->user?->name],
            ['⭐ Điểm:', $review->rating.'/5'],
            ['🧹 Sạch sẽ / 🛎️ Dịch vụ / 📍 Vị trí / 💵 Giá trị:', "{$review->cleanliness} / {$review->service} / {$review->location} / {$review->value}"],
            ['📝 Nhận xét:', F::excerpt($review->comment, 300)],
            ['📷 Ảnh:', $review->images->count() ?: null],
            ['🕒 Thời gian:', F::date($review->created_at, 'H:i d/m/Y')],
        ]);

        return new TelegramMessage(TelegramChannel::HOTEL, 'review.created', $html, F::buttons([
            F::button('🔍 Xem khách sạn', $review->hotel ? TelegramLinks::route('hotel.detail', $review->hotel->slug) : null),
            F::button('⚙️ Mở quản trị', TelegramLinks::admin('hotel', $review->hotel_id)),
        ]), "review.created:{$review->id}");
    }

    /**
     * @param  array<string, array{0: mixed, 1: mixed}>  $changes
     * @return array<int, array{0: string, 1: string}>
     */
    private function changeLines(array $changes): array
    {
        return collect($changes)->map(function ($pair, $field) {
            [$old, $new] = $pair;
            $format = fn ($v) => match (true) {
                is_bool($v) || in_array($field, ['is_active'], true) => $v ? 'Có' : 'Không',
                $field === 'base_price' => F::money($v),
                default => (string) ($v ?? '—'),
            };

            return ['• '.(self::FIELD_LABELS[$field] ?? $field).':', $format($old).' → '.$format($new)];
        })->values()->all();
    }

    /**
     * @return array<int, array{text: string, url: string}>
     */
    private function buttons(Hotel $hotel): array
    {
        return F::buttons([
            F::button('🔍 Xem cơ sở lưu trú', TelegramLinks::admin('hotel', $hotel->id)),
            F::button('🛂 Mở trang kiểm duyệt', TelegramLinks::adminIndex('hotel', ['is_active' => ['value' => 0]])),
        ]);
    }

    /**
     * @return array<int, array{text: string, url: string}>
     */
    private function roomButtons(RoomType $roomType): array
    {
        return F::buttons([F::button('🔍 Xem hạng phòng', TelegramLinks::admin('room_type', $roomType->id))]);
    }
}
