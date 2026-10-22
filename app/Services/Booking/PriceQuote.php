<?php

namespace App\Services\Booking;

/**
 * Kết quả báo giá một đơn đặt phòng.
 */
final readonly class PriceQuote
{
    public function __construct(
        public int $nights,
        public float $subtotal,
        public float $serviceFee,
        public float $taxAmount,
    ) {
    }

    public function total(): float
    {
        return $this->subtotal + $this->serviceFee + $this->taxAmount;
    }

    /**
     * Phần khách sạn nhận được (tiền phòng + thuế, không gồm phí nền tảng).
     */
    public function hotelAmount(): float
    {
        return $this->subtotal + $this->taxAmount;
    }
}
