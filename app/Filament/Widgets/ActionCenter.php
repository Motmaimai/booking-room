<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Contacts\ContactResource;
use App\Filament\Resources\Hotels\HotelResource;
use App\Filament\Resources\Places\PlaceResource;
use App\Models\Booking;
use App\Models\Contact;
use App\Models\Hotel;
use App\Models\Place;
use App\Models\Review;
use App\Services\AdminMetrics;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * "Việc cần xử lý" — các đầu việc tồn đọng của đội vận hành, bấm để mở thẳng danh sách đã lọc.
 * Không phụ thuộc kỳ báo cáo; tự làm mới mỗi phút.
 */
class ActionCenter extends BaseWidget
{
    protected int | string | array $columnSpan = 'full';

    protected ?string $pollingInterval = '60s';

    protected ?string $heading = 'Việc cần xử lý';

    protected ?string $description = 'Các đầu việc đang chờ đội vận hành. Bấm vào thẻ để mở danh sách tương ứng.';

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $today = today();

        $pending = Booking::query()->where('status', Booking::STATUS_PENDING);
        $oldestPending = (clone $pending)->min('created_at');

        $arrivals = Booking::query()->where('status', Booking::STATUS_CONFIRMED)->whereDate('check_in_date', $today)->count();
        $departures = Booking::query()->where('status', Booking::STATUS_CHECKED_IN)->whereDate('check_out_date', '<=', $today)->count();
        $payouts = Booking::query()
            ->where('status', Booking::STATUS_CHECKED_OUT)
            ->whereNotNull('paid_at')
            ->whereNull('escrow_released_at')
            ->count();

        $unpublished = Place::query()->where('is_published', false)->count();
        $inactiveHotels = Hotel::query()->where('is_active', false)->count();
        $unread = Contact::query()->where('is_read', false)->count();
        $badReviews = Review::query()->where('rating', '<=', 2)->where('created_at', '>=', now()->subDays(7))->count();

        return [
            $this->task('Đơn chờ xác nhận', (clone $pending)->count(), 'heroicon-o-clock', 'warning',
                $oldestPending ? 'Đơn cũ nhất tạo '.\Illuminate\Support\Carbon::parse($oldestPending)->diffForHumans() : null,
                BookingResource::canViewAny() ? BookingResource::getUrl('index', ['filters' => ['status' => ['value' => Booking::STATUS_PENDING]]]) : null),

            $this->task('Khách nhận phòng hôm nay', $arrivals, 'heroicon-o-arrow-right-end-on-rectangle', 'info',
                'Đơn đã xác nhận, check-in ngày '.$today->format('d/m'),
                BookingResource::canViewAny() ? BookingResource::getUrl('index', ['filters' => ['status' => ['value' => Booking::STATUS_CONFIRMED]]]) : null),

            $this->task('Khách cần trả phòng', $departures, 'heroicon-o-arrow-left-start-on-rectangle', 'info',
                'Đến hạn check-out hôm nay hoặc đã quá hạn',
                BookingResource::canViewAny() ? BookingResource::getUrl('index', ['filters' => ['status' => ['value' => Booking::STATUS_CHECKED_IN]]]) : null),

            $this->task('Chờ giải ngân cho khách sạn', $payouts, 'heroicon-o-banknotes', 'warning',
                'Khách đã trả phòng, tiền vẫn đang ký quỹ',
                BookingResource::canViewAny() ? BookingResource::getUrl('index', ['filters' => ['status' => ['value' => Booking::STATUS_CHECKED_OUT]]]) : null),

            $this->task('Địa điểm chờ duyệt', $unpublished, 'heroicon-o-map-pin', 'warning',
                'Bài check-in người dùng gửi lên chưa được hiển thị',
                PlaceResource::canViewAny() ? PlaceResource::getUrl('index', ['filters' => ['is_published' => ['value' => 0]]]) : null),

            $this->task('Khách sạn chưa kích hoạt', $inactiveHotels, 'heroicon-o-building-office-2', 'warning',
                'Đối tác mới cần kiểm tra hồ sơ',
                HotelResource::canViewAny() ? HotelResource::getUrl('index', ['filters' => ['is_active' => ['value' => 0]]]) : null),

            $this->task('Liên hệ chưa đọc', $unread, 'heroicon-o-envelope', 'danger',
                'Yêu cầu hỗ trợ từ khách hàng',
                ContactResource::canViewAny() ? ContactResource::getUrl('index', ['filters' => ['is_read' => ['value' => 0]]]) : null),

            $this->task('Đánh giá tiêu cực (7 ngày)', $badReviews, 'heroicon-o-face-frown', 'danger',
                'Đánh giá từ 2 sao trở xuống, nên liên hệ khách sạn'),
        ];
    }

    private function task(string $label, int $count, string $icon, string $color, ?string $hint, ?string $url = null): Stat
    {
        $stat = Stat::make($label, AdminMetrics::number($count))
            ->icon($icon)
            ->description($count ? ($hint ?? '') : 'Không có việc tồn đọng')
            ->descriptionIcon($count ? 'heroicon-m-exclamation-circle' : 'heroicon-m-check-circle')
            ->color($count ? $color : 'success');

        return $url ? $stat->url($url) : $stat;
    }
}
