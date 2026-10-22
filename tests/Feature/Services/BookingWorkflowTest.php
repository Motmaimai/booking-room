<?php

namespace Tests\Feature\Services;

use App\Exceptions\BusinessException;
use App\Models\Booking;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Booking\BookingCancellationService;
use App\Services\Booking\BookingPricingService;
use App\Services\Booking\BookingService;
use App\Services\Booking\BookingStatusService;
use App\Services\Booking\HotelBookingQuery;
use App\Services\Booking\RoomOccupancyReport;
use App\Services\Wallet\WithdrawalService;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\Concerns\CreatesDomainData;
use Tests\TestCase;

class BookingWorkflowTest extends TestCase
{
    use CreatesDomainData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Bảng settings có cột id bắt buộc nên không dùng GeneralSettings::save() (upsert) trong test
        DB::table('settings')->where('group', 'general')->where('name', 'tax')->update(['payload' => '"8"']);
        DB::table('settings')->where('group', 'general')->where('name', 'floor_fee')->update(['payload' => '"10"']);
        app()->forgetInstance(GeneralSettings::class);
    }

    private function nextWeekday(int $dayOfWeek): CarbonImmutable
    {
        $date = CarbonImmutable::today()->addDay();
        while ($date->dayOfWeek !== $dayOfWeek) {
            $date = $date->addDay();
        }

        return $date;
    }

    public function test_quote_uses_weekday_prices_and_platform_fees(): void
    {
        $room = $this->makeRoomType($this->makeHotel(User::factory()->create()), ['base_price' => 1_000_000]);
        $room->prices()->create(['day_of_week' => 6, 'price' => 1_500_000]); // Thứ bảy
        $friday = $this->nextWeekday(5);

        $quote = app(BookingPricingService::class)->quote($room->fresh(), $friday, $friday->addDays(2), 'platform');

        $this->assertSame(2, $quote->nights);
        $this->assertEquals(2_500_000, $quote->subtotal);       // T6 giá gốc + T7 giá cuối tuần
        $this->assertEquals(250_000, $quote->serviceFee);       // 10%
        $this->assertEquals(200_000, $quote->taxAmount);        // 8%
        $this->assertEquals(2_950_000, $quote->total());
        $this->assertEquals(2_700_000, $quote->hotelAmount());

        $direct = app(BookingPricingService::class)->quote($room->fresh(), $friday, $friday->addDays(2), 'hotel');
        $this->assertEquals(2_500_000, $direct->total());
    }

    public function test_platform_booking_is_priced_on_server_and_locks_escrow(): void
    {
        $customer = User::factory()->create();
        $room = $this->makeRoomType($this->makeHotel(User::factory()->create()), ['base_price' => 1_000_000]);

        $booking = app(BookingService::class)->create($customer, $room, [
            'customer_name' => 'Lan', 'customer_email' => 'lan@example.com', 'customer_phone' => '0900',
            'checkin' => now()->addDay()->toDateString(), 'checkout' => now()->addDays(3)->toDateString(),
            'adults' => 2, 'children' => 0, 'payment_method' => 'platform',
            'total' => 1, 'subtotal' => 1, // giá do client gửi lên phải bị bỏ qua
        ]);

        $this->assertSame(Booking::STATUS_PENDING, $booking->status);
        $this->assertEquals(2_360_000, $booking->total_price);
        $this->assertEquals(200_000, $booking->platform_fee);
        $this->assertEquals(2_160_000, $booking->hotel_amount);
        $wallet = Wallet::where('user_id', $customer->id)->sole();
        $this->assertEquals(2_360_000, $wallet->frozen_balance);
        $this->assertSame(2, Transaction::where('booking_id', $booking->id)->count());
    }

    public function test_booking_rejects_more_adults_than_room_allows(): void
    {
        $room = $this->makeRoomType($this->makeHotel(User::factory()->create()), ['max_adults' => 2]);

        $this->expectException(BusinessException::class);
        app(BookingService::class)->create(User::factory()->create(), $room, [
            'customer_name' => 'A', 'customer_email' => 'a@example.com', 'customer_phone' => '0900',
            'checkin' => now()->addDay()->toDateString(), 'checkout' => now()->addDays(2)->toDateString(),
            'adults' => 9, 'children' => 0, 'payment_method' => 'hotel',
        ]);
    }

    public function test_hotel_checkout_releases_escrow_once(): void
    {
        $owner = User::factory()->create();
        Wallet::create(['user_id' => User::factory()->create()->id, 'type' => Wallet::TYPE_ADMIN, 'balance' => 0, 'frozen_balance' => 0]);
        $booking = $this->makeBooking($this->makeRoomType($this->makeHotel($owner)), User::factory()->create(), [
            'status' => Booking::STATUS_CHECKED_IN, 'hotel_amount' => 900_000, 'platform_fee' => 100_000,
        ]);
        $statuses = app(BookingStatusService::class);

        $statuses->changeByHotel($booking, Booking::STATUS_CHECKED_OUT);
        $statuses->changeByHotel($booking->fresh(), Booking::STATUS_CHECKED_OUT);

        $booking->refresh();
        $this->assertNotNull($booking->checked_out_at);
        $this->assertNotNull($booking->escrow_released_at);
        $this->assertEquals(900_000, Wallet::where('user_id', $owner->id)->sole()->balance);
        $this->assertSame(1, Transaction::where('type', Transaction::TYPE_PAYOUT)->count());
    }

    public function test_hotel_cannot_set_unknown_status(): void
    {
        $booking = $this->makeBooking($this->makeRoomType($this->makeHotel(User::factory()->create())));

        $this->expectException(BusinessException::class);
        app(BookingStatusService::class)->changeByHotel($booking, 'refunded');
    }

    public function test_guest_can_only_cancel_pending_booking_and_reason_is_noted(): void
    {
        $room = $this->makeRoomType($this->makeHotel(User::factory()->create()));
        $pending = $this->makeBooking($room, null, ['note' => 'Tầng cao']);
        $confirmed = $this->makeBooking($room, null, ['status' => Booking::STATUS_CONFIRMED]);
        $service = app(BookingCancellationService::class);

        $service->cancelByGuest($pending, 'Đổi kế hoạch');
        $this->assertSame(Booking::STATUS_CANCELLED, $pending->fresh()->status);
        $this->assertSame('LÝ DO HỦY: Đổi kế hoạch | Tầng cao', $pending->fresh()->note);

        $this->expectException(BusinessException::class);
        $service->cancelByGuest($confirmed);
    }

    public function test_withdrawal_checks_balance_and_records_pending_payout(): void
    {
        $owner = User::factory()->create();
        $wallet = Wallet::create(['user_id' => $owner->id, 'type' => Wallet::TYPE_HOTEL, 'balance' => 50_000, 'frozen_balance' => 0]);
        $service = app(WithdrawalService::class);

        $transaction = $service->request($owner, 30_000);

        $this->assertEquals(20_000, $wallet->fresh()->balance);
        $this->assertSame(Transaction::STATUS_PENDING, $transaction->status);
        $this->assertSame('out', $transaction->direction);

        $this->expectException(BusinessException::class);
        $service->request($owner, 30_000);
    }

    public function test_today_stats_only_count_the_owners_bookings(): void
    {
        $owner = User::factory()->create();
        $mine = $this->makeRoomType($this->makeHotel($owner), ['quantity' => 4]);
        $theirs = $this->makeRoomType($this->makeHotel(User::factory()->create()));
        $this->makeBooking($mine, null, ['check_in_date' => today()->toDateString()]);
        $this->makeBooking($theirs, null, ['check_in_date' => today()->toDateString()]);

        $this->assertSame(['todayCheckins' => 1, 'availableRooms' => 4], app(HotelBookingQuery::class)->todayStats($owner));
    }

    public function test_occupancy_report_places_overlapping_bookings_on_separate_rows(): void
    {
        $owner = User::factory()->create();
        $room = $this->makeRoomType($this->makeHotel($owner), ['quantity' => 2]);
        $month = CarbonImmutable::today()->startOfMonth()->addMonth();
        $this->makeBooking($room, null, ['status' => Booking::STATUS_CONFIRMED, 'check_in_date' => $month->addDays(2)->toDateString(), 'check_out_date' => $month->addDays(5)->toDateString()]);
        $this->makeBooking($room, null, ['status' => Booking::STATUS_CHECKED_IN, 'check_in_date' => $month->addDays(3)->toDateString(), 'check_out_date' => $month->addDays(4)->toDateString()]);

        $report = app(RoomOccupancyReport::class)->build($owner, $month->year, $month->month);

        $rows = $report['matrixData'][$room->id]['rows'];
        $this->assertCount(2, $rows);
        $this->assertSame(3, $rows[0][$month->addDays(2)->toDateString()]['colspan']);
        $this->assertSame(0, $report['dailyAvailableCount'][$month->addDays(3)->toDateString()]);
        $this->assertSame(1, $report['dailyAvailableCount'][$month->addDays(4)->toDateString()]);
    }

    public function test_booking_page_creates_direct_booking_and_redirects(): void
    {
        Mail::fake();
        $customer = $this->userWithRole('user');
        $hotel = $this->makeHotel(User::factory()->create(), ['email' => 'hotel@example.com']);
        $room = $this->makeRoomType($hotel, ['base_price' => 700_000]);

        Livewire::actingAs($customer)
            ->test('booking-room', ['hotel' => $hotel, 'roomType' => $room])
            ->set('payment_method', 'hotel')
            ->set('customer_phone', '0912345678')
            ->set('subtotal', 1) // sửa giá từ client không có tác dụng
            ->call('confirmBooking')
            ->assertRedirect();

        $booking = Booking::sole();
        $this->assertEquals(700_000, $booking->total_price);
        $this->assertSame($customer->id, $booking->user_id);
        Mail::assertQueued(\App\Mail\CustomerBookingConfirmedMail::class);
        Mail::assertQueued(\App\Mail\HotelNewBookingMail::class);
    }

    public function test_hotel_manager_cannot_update_other_hotels_booking(): void
    {
        $owner = $this->userWithRole('hotel_owner');
        $this->makeHotel($owner);
        $foreign = $this->makeBooking($this->makeRoomType($this->makeHotel(User::factory()->create())));

        try {
            Livewire::actingAs($owner)
                ->test('hotel.booking-manager')
                ->call('updateStatus', $foreign->id, Booking::STATUS_CANCELLED);
            $this->fail('Expected ModelNotFoundException');
        } catch (ModelNotFoundException) {
        }

        $this->assertSame(Booking::STATUS_PENDING, $foreign->fresh()->status);
    }

    public function test_guest_cannot_open_someone_elses_booking_details(): void
    {
        $customer = $this->userWithRole('user');
        $foreign = $this->makeBooking($this->makeRoomType($this->makeHotel(User::factory()->create())), User::factory()->create());

        $this->expectException(ModelNotFoundException::class);

        Livewire::actingAs($customer)
            ->test('user.booking-history')
            ->call('openDetail', $foreign->id);
    }
}
