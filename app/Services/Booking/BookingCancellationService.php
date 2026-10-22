<?php

namespace App\Services\Booking;

use App\Exceptions\BusinessException;
use App\Models\Booking;

/**
 * Khách huỷ đơn của mình. Chỉ đơn đang "chờ xác nhận" mới được huỷ.
 *
 * Lưu ý: hiện chưa hoàn / mở băng tiền ký quỹ khi khách huỷ đơn đã thanh toán qua nền tảng
 * (giữ nguyên hành vi cũ — xem docs/architecture-refactor-plan.md).
 */
class BookingCancellationService
{
    /**
     * @throws BusinessException khi đơn không còn ở trạng thái chờ xác nhận.
     */
    public function cancelByGuest(Booking $booking, ?string $reason = null): Booking
    {
        if ($booking->status !== Booking::STATUS_PENDING) {
            throw new BusinessException('Chỉ có thể huỷ đơn đang chờ xác nhận.');
        }

        $attributes = ['status' => Booking::STATUS_CANCELLED];

        if ($reason !== null) {
            $attributes['note'] = 'LÝ DO HỦY: '.$reason.' | '.($booking->note ?? '');
        }

        $booking->update($attributes);

        return $booking;
    }
}
