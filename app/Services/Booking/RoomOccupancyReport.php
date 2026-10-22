<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\RoomType;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

/**
 * Sơ đồ phòng theo tháng (kiểu Gantt) cho chủ khách sạn: mỗi hạng phòng có các hàng,
 * mỗi đơn chiếm một dải ô liên tiếp; kèm số phòng trống từng ngày và công suất trung bình.
 */
class RoomOccupancyReport
{
    private const AVAILABLE_CELL = ['status' => 'available', 'colspan' => 1, 'color' => 'bg-slate-50/40 hover:bg-rose-50 text-slate-300'];

    /**
     * @return array{daysInMonth: CarbonPeriod, matrixData: array, totalRoomsCount: int, averageOccupancy: float, dailyAvailableCount: array<string, int>}
     */
    public function build(User $owner, int $year, int $month): array
    {
        $startOfMonth = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();
        $daysInMonth = CarbonPeriod::create($startOfMonth, $endOfMonth);

        $monthDates = [];
        foreach ($daysInMonth as $day) {
            $monthDates[] = $day->format('Y-m-d');
        }

        $roomTypes = RoomType::whereHas('hotel', fn ($q) => $q->where('owner_id', $owner->id))
            ->where('is_active', true)
            ->get();

        $totalRoomsCount = (int) $roomTypes->sum('quantity');
        $bookings = $this->bookingsOverlapping($owner, $startOfMonth, $endOfMonth);

        $dailyAvailableCount = [];
        foreach ($monthDates as $dateStr) {
            $occupied = $bookings->filter(function ($booking) use ($dateStr) {
                $in = Carbon::parse($booking->check_in_date)->format('Y-m-d');
                $out = Carbon::parse($booking->check_out_date)->format('Y-m-d');

                return $dateStr >= $in && $dateStr < $out;
            })->count();

            $dailyAvailableCount[$dateStr] = max($totalRoomsCount - $occupied, 0);
        }

        $matrixData = [];
        $occupiedCellsCount = 0;

        foreach ($roomTypes as $roomType) {
            $rows = $this->layoutRows($bookings->where('room_type_id', $roomType->id)->values(), $monthDates, $startOfMonth, $endOfMonth, $occupiedCellsCount);

            $matrixData[$roomType->id] = [
                'info' => $roomType,
                'rows' => $rows ?: [array_fill_keys($monthDates, self::AVAILABLE_CELL)],
            ];
        }

        $totalCells = count($monthDates) * max($totalRoomsCount, 1);

        return [
            'daysInMonth' => $daysInMonth,
            'matrixData' => $matrixData,
            'totalRoomsCount' => $totalRoomsCount,
            'averageOccupancy' => $totalCells > 0 ? round(($occupiedCellsCount / $totalCells) * 100, 1) : 0,
            'dailyAvailableCount' => $dailyAvailableCount,
        ];
    }

    /**
     * Đơn đã xác nhận / đang ở giao với tháng, sắp theo ngày nhận phòng rồi theo số đêm giảm dần.
     *
     * @return Collection<int, Booking>
     */
    private function bookingsOverlapping(User $owner, Carbon $start, Carbon $end): Collection
    {
        return Booking::whereHas('hotel', fn ($q) => $q->where('owner_id', $owner->id))
            ->whereIn('status', [Booking::STATUS_CONFIRMED, Booking::STATUS_CHECKED_IN])
            ->where('check_in_date', '<=', $end->format('Y-m-d'))
            ->where('check_out_date', '>=', $start->format('Y-m-d'))
            ->get()
            ->sort(function (Booking $a, Booking $b) {
                return Carbon::parse($a->check_in_date) <=> Carbon::parse($b->check_in_date)
                    ?: $this->nights($b) <=> $this->nights($a);
            })
            ->values();
    }

    /**
     * Xếp các đơn vào hàng: đơn đặt vào hàng đầu tiên còn trống cho toàn bộ khoảng ngày của nó.
     */
    private function layoutRows(Collection $bookings, array $monthDates, Carbon $startOfMonth, Carbon $endOfMonth, int &$occupiedCellsCount): array
    {
        $rows = [];

        foreach ($bookings as $booking) {
            $bookingIn = Carbon::parse($booking->check_in_date);
            $bookingOut = Carbon::parse($booking->check_out_date);

            $spanStart = $bookingIn->lt($startOfMonth) ? $startOfMonth->copy() : $bookingIn->copy();
            $spanEnd = $bookingOut->gt($endOfMonth) ? $endOfMonth->copy()->addDay() : $bookingOut->copy();

            if ($spanStart->gte($spanEnd)) {
                continue;
            }

            $occupiedDates = [];
            foreach (CarbonPeriod::create($spanStart->format('Y-m-d'), $spanEnd->copy()->subDay()->format('Y-m-d')) as $day) {
                $occupiedDates[] = $day->format('Y-m-d');
            }

            if (empty($occupiedDates)) {
                continue;
            }

            $rowIndex = 0;
            while (isset($rows[$rowIndex]) && $this->hasConflict($rows[$rowIndex], $occupiedDates)) {
                $rowIndex++;
            }

            $rows[$rowIndex] ??= array_fill_keys($monthDates, self::AVAILABLE_CELL);

            $colspan = count($occupiedDates);
            $rows[$rowIndex][$occupiedDates[0]] = [
                'status' => 'occupied',
                'colspan' => $colspan,
                'booking_code' => $booking->booking_code,
                'customer' => $booking->customer_name,
                'phone' => $booking->customer_phone,
                'nights' => $bookingIn->diffInDays($bookingOut),
                'period' => $bookingIn->format('d/m').' - '.$bookingOut->format('d/m'),
                'color' => $booking->status == Booking::STATUS_CHECKED_IN
                    ? 'bg-emerald-500 text-white border-emerald-600 shadow-sm'
                    : 'bg-blue-500 text-white border-blue-600 shadow-sm',
            ];
            $occupiedCellsCount += $colspan;

            for ($i = 1; $i < $colspan; $i++) {
                $rows[$rowIndex][$occupiedDates[$i]] = ['status' => 'shadow'];
            }
        }

        return $rows;
    }

    private function nights(Booking $booking): float
    {
        return Carbon::parse($booking->check_in_date)->diffInDays(Carbon::parse($booking->check_out_date));
    }

    private function hasConflict(array $row, array $dates): bool
    {
        foreach ($dates as $date) {
            if (isset($row[$date]) && $row[$date]['status'] !== 'available') {
                return true;
            }
        }

        return false;
    }
}
