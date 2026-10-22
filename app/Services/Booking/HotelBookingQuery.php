<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\RoomType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Truy vấn đọc / thống kê đơn đặt phòng phía chủ khách sạn (luôn giới hạn theo chủ sở hữu).
 */
class HotelBookingQuery
{
    /** Trạng thái được tính vào doanh thu của chủ khách sạn */
    public const REVENUE_STATUSES = [Booking::STATUS_CONFIRMED, Booking::STATUS_CHECKED_IN, Booking::STATUS_CHECKED_OUT];

    /**
     * @return Builder<Booking>
     */
    public function ofOwner(User $owner): Builder
    {
        return Booking::whereHas('hotel', fn (Builder $q) => $q->where('owner_id', $owner->id));
    }

    public function findForOwner(User $owner, string $bookingId): Booking
    {
        return $this->ofOwner($owner)->findOrFail($bookingId);
    }

    public function paginateForHotel(Hotel $hotel, ?string $search, ?string $status, int $perPage = 10): LengthAwarePaginator
    {
        return Booking::where('hotel_id', $hotel->id)
            ->with(['roomType'])
            ->when($search, fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('booking_code', 'like', "%{$search}%")
                ->orWhere('customer_name', 'like', "%{$search}%")
                ->orWhere('customer_phone', 'like', "%{$search}%")))
            ->when($status, fn (Builder $q) => $q->where('status', $status))
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Số liệu tháng hiện tại cho trang quản lý đơn.
     *
     * @return array{monthlyRevenue: float, pendingCount: int, activeRoomsCount: int, cancellationRate: float}
     */
    public function managerStats(User $owner): array
    {
        $now = CarbonImmutable::now();
        $thisMonth = fn () => $this->ofOwner($owner)->whereMonth('created_at', $now->month)->whereYear('created_at', $now->year);

        $total = $thisMonth()->count();
        $cancelled = $thisMonth()->where('status', Booking::STATUS_CANCELLED)->count();

        return [
            'monthlyRevenue' => (float) $thisMonth()->whereIn('status', self::REVENUE_STATUSES)->sum('total_price'),
            'pendingCount' => $this->ofOwner($owner)->where('status', Booking::STATUS_PENDING)->count(),
            'activeRoomsCount' => (int) $this->ofOwner($owner)->where('status', Booking::STATUS_CHECKED_IN)->sum('rooms'),
            'cancellationRate' => $total > 0 ? round($cancelled / $total * 100, 1) : 0,
        ];
    }

    /**
     * Số liệu tổng quan cho dashboard chủ khách sạn.
     *
     * @return array{total_revenue: float, revenue_growth: float, pending_bookings: int, total_bookings: int, avg_rating: mixed}
     */
    public function dashboardStats(Hotel $hotel): array
    {
        $now = CarbonImmutable::now();
        $lastMonth = $now->subMonth();
        $revenueIn = fn (CarbonImmutable $month) => (float) Booking::where('hotel_id', $hotel->id)
            ->whereMonth('created_at', $month->month)
            ->whereYear('created_at', $month->year)
            ->whereIn('status', self::REVENUE_STATUSES)
            ->sum('total_price');

        $current = $revenueIn($now);
        $previous = $revenueIn($lastMonth);

        $growth = 0;
        if ($previous > 0) {
            $growth = round(($current - $previous) / $previous * 100, 1); // Làm tròn 1 chữ số thập phân
        } elseif ($current > 0) {
            $growth = 100;
        }

        return [
            'total_revenue' => $current,
            'revenue_growth' => $growth,
            'pending_bookings' => Booking::where('hotel_id', $hotel->id)->where('status', Booking::STATUS_PENDING)->count(),
            'total_bookings' => Booking::where('hotel_id', $hotel->id)->count(),
            'avg_rating' => $hotel->average_rating,
        ];
    }

    /**
     * @return Collection<int, Booking>
     */
    public function recentForHotel(Hotel $hotel, int $limit = 5): Collection
    {
        return Booking::where('hotel_id', $hotel->id)->latest()->take($limit)->get();
    }

    /**
     * @return Collection<int, Booking>
     */
    public function pendingForOwner(User $owner, int $limit = 5): Collection
    {
        return $this->ofOwner($owner)
            ->with(['roomType', 'hotel'])
            ->where('status', Booking::STATUS_PENDING)
            ->orderBy('created_at', 'desc')
            ->take($limit)
            ->get();
    }

    /**
     * @return array{todayCheckins: int, availableRooms: int}
     */
    public function todayStats(User $owner): array
    {
        return [
            'todayCheckins' => $this->ofOwner($owner)->whereDate('check_in_date', CarbonImmutable::today())->count(),
            'availableRooms' => (int) RoomType::whereHas('hotel', fn (Builder $q) => $q->where('owner_id', $owner->id))
                ->where('is_active', true)
                ->sum('quantity'),
        ];
    }

    /**
     * @return Collection<int, RoomType>
     */
    public function activeRoomTypesWithBookings(User $owner): Collection
    {
        return RoomType::with(['hotel', 'bookings'])
            ->whereHas('hotel', fn (Builder $q) => $q->where('owner_id', $owner->id))
            ->where('is_active', true)
            ->get();
    }
}
