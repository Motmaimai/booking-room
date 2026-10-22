<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    /**
     * Khách đặt phòng và chủ khách sạn của đơn được xem chi tiết đơn.
     */
    public function view(User $user, Booking $booking): bool
    {
        return $booking->user_id === $user->id || $this->ownsHotel($user, $booking);
    }

    /**
     * Chủ khách sạn xử lý đơn (xác nhận, nhận / trả phòng, huỷ).
     */
    public function manage(User $user, Booking $booking): bool
    {
        return $this->ownsHotel($user, $booking);
    }

    /**
     * Khách huỷ đơn của chính mình.
     */
    public function cancel(User $user, Booking $booking): bool
    {
        return $booking->user_id === $user->id;
    }

    private function ownsHotel(User $user, Booking $booking): bool
    {
        return $booking->hotel()->where('owner_id', $user->id)->exists();
    }
}
