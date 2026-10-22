<?php

namespace App\Services\Booking;

use App\Exceptions\BusinessException;
use App\Models\Booking;
use App\Services\BookingPaymentService;
use Illuminate\Support\Facades\DB;

/**
 * Chuyển trạng thái đơn đặt phòng.
 *
 * - Chủ khách sạn: xác nhận, nhận phòng, trả phòng (giải ngân ký quỹ cho khách sạn), huỷ.
 * - Khách: tự check-in khi đơn đã xác nhận, tự check-out khi đang ở.
 */
class BookingStatusService
{
    public const STATUSES = [
        Booking::STATUS_PENDING,
        Booking::STATUS_CONFIRMED,
        Booking::STATUS_CHECKED_IN,
        Booking::STATUS_CHECKED_OUT,
        Booking::STATUS_CANCELLED,
    ];

    public function __construct(private readonly BookingPaymentService $payments)
    {
    }

    /**
     * Chủ khách sạn đổi trạng thái đơn. Trả phòng lần đầu sẽ giải ngân ký quỹ.
     *
     * @throws BusinessException khi trạng thái không hợp lệ.
     */
    public function changeByHotel(Booking $booking, string $status): Booking
    {
        if (! in_array($status, self::STATUSES, true)) {
            throw new BusinessException(__('bc2a40da-b58a-43d3-9d17-f464aa21eca1'));
        }

        return DB::transaction(function () use ($booking, $status) {
            $attributes = ['status' => $status];

            if ($status === Booking::STATUS_CHECKED_IN) {
                $attributes['checked_in_at'] = now();
            }

            if ($status === Booking::STATUS_CHECKED_OUT) {
                $attributes['checked_out_at'] = now();
            }

            $booking->update($attributes);

            if ($status === Booking::STATUS_CHECKED_OUT && is_null($booking->escrow_released_at)) {
                $this->payments->releaseEscrow($booking);
                $booking->update(['escrow_released_at' => now()]);
            }

            return $booking;
        });
    }

    public function confirm(Booking $booking): Booking
    {
        $booking->update(['status' => Booking::STATUS_CONFIRMED]);

        return $booking;
    }

    /**
     * @throws BusinessException khi đơn chưa được xác nhận.
     */
    public function checkInByGuest(Booking $booking): Booking
    {
        $this->requireStatus($booking, Booking::STATUS_CONFIRMED);

        $booking->update(['status' => Booking::STATUS_CHECKED_IN]);

        return $booking;
    }

    /**
     * Khách tự trả phòng: chỉ đổi trạng thái và ghi chú thời điểm (không giải ngân ký quỹ).
     *
     * @throws BusinessException khi khách chưa nhận phòng.
     */
    public function checkOutByGuest(Booking $booking): Booking
    {
        $this->requireStatus($booking, Booking::STATUS_CHECKED_IN);

        $booking->update([
            'status' => Booking::STATUS_CHECKED_OUT,
            'note' => __('4baa9b42-2711-4d60-8b23-74827a80bfdb').now()->format('H:i d/m/Y').' | '.($booking->note ?? ''),
        ]);

        return $booking;
    }

    private function requireStatus(Booking $booking, string $status): void
    {
        if ($booking->status !== $status) {
            throw new BusinessException('Đơn đặt phòng không còn ở trạng thái cho phép thao tác này.');
        }
    }
}
