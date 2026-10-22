<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\RoomType;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;

/**
 * Tính giá đặt phòng: giá từng đêm theo thứ trong tuần (nếu có) hoặc giá cơ bản,
 * cộng phí nền tảng và thuế khi khách thanh toán qua nền tảng.
 */
class BookingPricingService
{
    public const PAYMENT_PLATFORM = 'platform';

    public function __construct(private readonly GeneralSettings $settings)
    {
    }

    /** Phí nền tảng (%) */
    public function serviceFeeRate(): float
    {
        return (float) $this->settings->floor_fee;
    }

    /** Thuế (%) */
    public function taxRate(): float
    {
        return (float) $this->settings->tax;
    }

    public function quote(RoomType $roomType, CarbonInterface|string $checkin, CarbonInterface|string $checkout, string $paymentMethod): PriceQuote
    {
        $start = CarbonImmutable::parse($checkin)->startOfDay();
        $end = CarbonImmutable::parse($checkout)->startOfDay();

        $subtotal = 0.0;
        $nights = 0;

        if ($end->greaterThan($start)) {
            $weeklyPrices = $roomType->prices;

            foreach (CarbonPeriod::create($start, $end->subDay()) as $date) {
                $priceRecord = $weeklyPrices->firstWhere('day_of_week', $date->dayOfWeek); // 0 (CN) - 6 (T7)
                $subtotal += (float) ($priceRecord ? $priceRecord->price : $roomType->base_price);
                $nights++;
            }
        }

        if ($paymentMethod !== self::PAYMENT_PLATFORM) {
            return new PriceQuote($nights, $subtotal, 0.0, 0.0);
        }

        return new PriceQuote(
            $nights,
            $subtotal,
            $subtotal * ($this->serviceFeeRate() / 100),
            $subtotal * ($this->taxRate() / 100),
        );
    }
}
