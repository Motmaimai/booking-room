<?php

namespace App\Services\Booking;

use App\Exceptions\BusinessException;
use App\Models\Booking;
use App\Models\RoomType;
use App\Models\User;
use App\Services\BookingPaymentService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Tạo đơn đặt phòng của khách.
 */
class BookingService
{
    public const MAX_CHILDREN = 4;

    public function __construct(
        private readonly BookingPricingService $pricing,
        private readonly BookingPaymentService $payments,
    ) {
    }

    /**
     * Tạo đơn ở trạng thái "chờ xác nhận". Giá luôn được tính lại tại server.
     * Thanh toán qua nền tảng sẽ khoá tiền ký quỹ của khách trong cùng transaction.
     *
     * @param  array{customer_name: string, customer_email: string, customer_phone: string, checkin: string, checkout: string, adults: int, children: int, note?: ?string, payment_method: string}  $data
     *
     * @throws BusinessException khi ngày ở hoặc số khách không hợp lệ.
     */
    public function create(?User $customer, RoomType $roomType, array $data): Booking
    {
        $this->guardStay($roomType, $data);

        $quote = $this->pricing->quote($roomType, $data['checkin'], $data['checkout'], $data['payment_method']);

        return DB::transaction(function () use ($customer, $roomType, $data, $quote) {
            $booking = Booking::create([
                'hotel_id' => $roomType->hotel_id,
                'room_type_id' => $roomType->id,
                'user_id' => $customer?->id,

                'booking_code' => 'BK-'.strtoupper(Str::random(8)),

                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'customer_phone' => $data['customer_phone'],

                'check_in_date' => $data['checkin'],
                'check_out_date' => $data['checkout'],

                'adults' => $data['adults'],
                'children' => $data['children'],
                'rooms' => 1,

                'subtotal' => $quote->subtotal,
                'tax_amount' => $quote->taxAmount,
                'platform_fee' => $quote->serviceFee,
                'hotel_amount' => $quote->hotelAmount(),
                'total_price' => $quote->total(),

                'status' => Booking::STATUS_PENDING,

                'note' => $data['note'] ?? null,
                'payment_method' => $data['payment_method'],
            ]);

            if ($data['payment_method'] === BookingPricingService::PAYMENT_PLATFORM) {
                $this->payments->lockEscrow(
                    booking: $booking,
                    subtotal: $quote->subtotal,
                    taxAmount: $quote->taxAmount,
                    platformFee: $quote->serviceFee,
                );
            }

            return $booking;
        });
    }

    private function guardStay(RoomType $roomType, array $data): void
    {
        if (! CarbonImmutable::parse($data['checkout'])->greaterThan(CarbonImmutable::parse($data['checkin']))) {
            throw new BusinessException(__('3234bd8f-7137-492c-aa10-b7b47463e8fd'));
        }

        $adults = (int) $data['adults'];
        $children = (int) $data['children'];

        if ($adults < 1 || ($roomType->max_adults && $adults > $roomType->max_adults) || $children < 0 || $children > self::MAX_CHILDREN) {
            throw new BusinessException('Số khách không phù hợp với hạng phòng đã chọn.');
        }
    }
}
