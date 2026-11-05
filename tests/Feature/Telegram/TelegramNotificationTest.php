<?php

namespace Tests\Feature\Telegram;

use App\Jobs\SendTelegramMessage;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\PlaceComment;
use App\Models\PlaceLike;
use App\Models\Review;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Booking\BookingCancellationService;
use App\Services\Booking\BookingService;
use App\Services\Booking\BookingStatusService;
use App\Services\Itinerary\ItineraryService;
use App\Services\Place\PlaceService;
use App\Services\Telegram\TelegramChannel;
use App\Services\Telegram\TelegramMessage;
use App\Services\Telegram\TelegramNotificationService;
use App\Services\User\RegistrationService;
use App\Services\Wallet\WithdrawalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesDomainData;
use Tests\TestCase;

class TelegramNotificationTest extends TestCase
{
    use CreatesDomainData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'telegram.enabled' => true,
            'telegram.bot_token' => '123456:TEST-TOKEN',
            'telegram.chats.admin' => ['-1001'],
            'telegram.chats.booking' => ['-1002', '-1003'],
            'telegram.public_urls_only' => false,
            'app.url' => 'https://checkinnao.com',
        ]);
        DB::table('settings')->where('name', 'tax')->update(['payload' => '"8"']);
        DB::table('settings')->where('name', 'floor_fee')->update(['payload' => '"10"']);

        Queue::fake();
        Storage::fake('public');
    }

    /**
     * @return Collection<int, SendTelegramMessage>
     */
    private function sent(?string $event = null): Collection
    {
        return Queue::pushed(SendTelegramMessage::class)
            ->filter(fn (SendTelegramMessage $job) => $event === null || $job->event === $event)
            ->values();
    }

    private function assertSentOnce(string $event, string ...$contains): SendTelegramMessage
    {
        $jobs = $this->sent($event)->unique('chatId');
        $this->assertNotEmpty($jobs, "Không có tin [$event]. Đã gửi: ".$this->sent()->pluck('event')->implode(', '));
        $this->assertCount($jobs->count(), $this->sent($event), "Tin [$event] bị gửi trùng");

        foreach ($contains as $text) {
            $this->assertStringContainsString($text, $jobs->first()->html);
        }

        return $jobs->first();
    }

    // ---------------------------------------------------------------- Service

    public function test_nothing_is_queued_when_disabled(): void
    {
        config(['telegram.enabled' => false]);

        $this->makePlace(User::factory()->create());

        $this->assertCount(0, $this->sent());
    }

    public function test_disabled_channel_is_skipped(): void
    {
        config(['telegram.channels.social' => false]);

        $this->makePlace(User::factory()->create());

        $this->assertCount(0, $this->sent('place.created'));
    }

    public function test_channel_without_own_chat_falls_back_to_admin_and_booking_fans_out(): void
    {
        $service = app(TelegramNotificationService::class);

        $this->assertSame(['-1001'], $service->chatIds(TelegramChannel::SOCIAL));
        $this->assertSame(['-1002', '-1003'], $service->chatIds(TelegramChannel::BOOKING));
    }

    public function test_duplicate_events_are_sent_once(): void
    {
        $service = app(TelegramNotificationService::class);
        $message = new TelegramMessage(TelegramChannel::ADMIN, 'test', 'x', dedupeKey: 'same');

        $this->assertTrue($service->send($message));
        $this->assertFalse($service->send($message));
        $this->assertCount(1, $this->sent('test'));
    }

    public function test_nothing_is_sent_when_transaction_rolls_back(): void
    {
        try {
            DB::transaction(function () {
                $this->makePlace(User::factory()->create());
                throw new \RuntimeException('rollback');
            });
        } catch (\RuntimeException) {
        }

        $this->assertCount(0, $this->sent());
    }

    public function test_html_is_escaped(): void
    {
        $user = User::factory()->create(['name' => '<b>Hacker</b> & co']);
        $this->makePlace($user, ['title' => '<script>alert(1)</script>']);

        $html = $this->assertSentOnce('place.created')->html;
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('&lt;b&gt;Hacker&lt;/b&gt; &amp; co', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    // ---------------------------------------------------------------- Social

    public function test_user_registered(): void
    {
        \App\Models\Role::findOrCreate('user', 'web');

        app(RegistrationService::class)->register([
            'name' => 'Nguyễn Văn A', 'email' => 'a@example.com', 'password' => 'password', 'role' => 'user',
        ]);

        $this->assertSentOnce('user.registered', 'NGƯỜI DÙNG MỚI', 'Nguyễn Văn A', 'a@example.com', 'Khách hàng (User)');
    }

    public function test_new_checkin_with_images_and_buttons(): void
    {
        $author = User::factory()->create(['name' => 'Lan']);

        $place = app(PlaceService::class)->create($author, [
            'title' => 'Vịnh Hạ Long', 'address' => 'Quảng Ninh', 'description' => 'Một ngày tuyệt vời tại Hạ Long!',
            'province_id' => null, 'category_id' => null,
        ], [UploadedFile::fake()->image('1.jpg'), UploadedFile::fake()->image('2.jpg'), UploadedFile::fake()->image('3.jpg')]);

        $job = $this->assertSentOnce('place.created', 'Vịnh Hạ Long', 'Lan', 'Có 3 ảnh đính kèm', 'Một ngày tuyệt vời');
        $urls = collect($job->replyMarkup['inline_keyboard'])->flatten(1)->pluck('url');
        $this->assertContains(route('place.detail', $place->slug), $urls);
        $this->assertTrue($urls->contains(fn ($url) => str_contains($url, '/admin-checkinnao/places/'.$place->id)));
    }

    public function test_new_itinerary_post(): void
    {
        app(ItineraryService::class)->create(User::factory()->create(['name' => 'Minh']), [
            'title' => 'Những địa điểm không thể bỏ qua tại Ninh Bình', 'description' => str_repeat('Tràng An đẹp. ', 50),
        ], [['title' => 'Ngày 1', 'activities' => []]]);

        $html = $this->assertSentOnce('itinerary.created', 'Ninh Bình', 'Minh')->html;
        $this->assertLessThan(1200, mb_strlen($html), 'Nội dung bài dài phải được rút gọn');
    }

    public function test_admin_hiding_content(): void
    {
        $place = $this->makePlace(User::factory()->create());
        $this->actingAs($this->userWithRole('admin', ['name' => 'Admin Hà']));

        $place->update(['is_published' => false]);

        $this->assertSentOnce('place.visibility', 'NỘI DUNG BỊ ẨN', 'Admin Hà (Quản trị viên)');
    }

    public function test_likes_are_not_sent_individually_but_in_digest(): void
    {
        $owner = User::factory()->create();
        $fans = User::factory()->count(3)->create();
        $place = $this->makePlace($owner, ['title' => 'Đồi chè Cầu Đất']);
        Queue::fake(); // bỏ các tin người dùng mới / check-in ở trên

        foreach ($fans as $fan) {
            PlaceLike::create(['user_id' => $fan->id, 'place_id' => $place->id]);
        }
        PlaceComment::create(['user_id' => $owner->id, 'place_id' => $place->id, 'content' => 'Ok']);
        $this->assertCount(0, $this->sent());

        Artisan::call('telegram:community-digest');

        $this->assertSentOnce('community.digest', 'Lượt thích check-in:</b>', 'Đồi chè Cầu Đất — 4 tương tác');
    }

    // ---------------------------------------------------------------- Hotel

    public function test_hotel_owner_registration_sends_owner_and_hotel_notifications(): void
    {
        \App\Models\Role::findOrCreate('hotel_owner', 'web');

        app(RegistrationService::class)->register([
            'name' => 'Trần B', 'email' => 'b@example.com', 'password' => 'password', 'role' => 'hotel_owner',
            'hotel_name' => 'ABC Hotel', 'hotel_phone' => '0900', 'address' => 'Ninh Bình',
        ]);

        $this->assertSentOnce('user.registered', 'CHỦ KHÁCH SẠN MỚI ĐĂNG KÝ');
        $this->assertSentOnce('hotel.created', 'ABC Hotel', 'Trần B', 'Chờ duyệt');
    }

    public function test_hotel_approval_and_suspension(): void
    {
        $hotel = $this->makeHotel(User::factory()->create(), ['is_active' => false, 'name' => 'ABC Hotel']);
        $this->actingAs($this->userWithRole('super_admin', ['name' => 'Sếp']));

        $hotel->update(['is_active' => true]);
        $this->assertSentOnce('hotel.activated', 'KHÁCH SẠN ĐƯỢC KÍCH HOẠT', 'Sếp (Quản trị viên)');

        $hotel->update(['is_active' => false]);
        $this->assertSentOnce('hotel.deactivated', 'TẠM NGỪNG');
    }

    public function test_room_price_change_and_review(): void
    {
        $hotel = $this->makeHotel(User::factory()->create());
        $room = $this->makeRoomType($hotel, ['base_price' => 1_000_000, 'name' => 'Deluxe Double']);
        $this->travel(5)->minutes();

        $room->update(['base_price' => 1_200_000]);
        $this->assertSentOnce('room_type.updated', 'Deluxe Double', '1.000.000 VNĐ → 1.200.000 VNĐ');

        $room->prices()->create(['day_of_week' => 6, 'price' => 1_500_000]);
        $this->assertSentOnce('room_type.prices', 'T7:</b> 1.500.000 VNĐ');

        Review::create(['hotel_id' => $hotel->id, 'user_id' => User::factory()->create()->id, 'rating' => 2, 'comment' => 'Phòng ồn',
            'cleanliness' => 2, 'service' => 2, 'location' => 3, 'value' => 2, 'is_visible' => true]);
        $this->assertSentOnce('review.created', 'ĐÁNH GIÁ THẤP', 'Phòng ồn');
    }

    // ---------------------------------------------------------------- Booking

    private function bookingFor(string $paymentMethod = 'platform'): Booking
    {
        $hotel = $this->makeHotel($this->userWithRole('hotel_owner', ['name' => 'Trần Văn B']), ['name' => 'ABC Hotel']);
        $room = $this->makeRoomType($hotel, ['name' => 'Deluxe Double', 'base_price' => 1_000_000, 'max_adults' => 4]);

        return app(BookingService::class)->create($this->userWithRole('user', ['name' => 'Nguyễn Văn A']), $room, [
            'customer_name' => 'Nguyễn Văn A', 'customer_email' => 'customer@example.com', 'customer_phone' => '0912345678',
            'checkin' => now()->addDays(5)->toDateString(), 'checkout' => now()->addDays(7)->toDateString(),
            'adults' => 3, 'children' => 1, 'payment_method' => $paymentMethod,
        ]);
    }

    public function test_new_booking_uses_stored_snapshot(): void
    {
        $booking = $this->bookingFor();

        $job = $this->assertSentOnce('booking.created', 'BOOKING MỚI', $booking->booking_code, 'Nguyễn Văn A', 'customer@example.com',
            '0912345678', 'ABC Hotel', 'Trần Văn B', 'Deluxe Double', 'Số đêm:</b> 2', '3 người lớn, 1 trẻ em',
            '2.360.000 VNĐ', 'VietQR', 'Chờ xác nhận');
        $this->assertCount(2, $this->sent('booking.created'), 'Nhóm booking có 2 chat');
        $this->assertTrue(collect($job->replyMarkup['inline_keyboard'])->flatten(1)->pluck('url')
            ->contains(fn ($url) => str_contains($url, '/admin-checkinnao/bookings/'.$booking->id)));
    }

    public function test_booking_confirmed_by_hotel(): void
    {
        $booking = $this->bookingFor();
        $this->actingAs($booking->hotel->owner);

        app(BookingStatusService::class)->changeByHotel($booking, Booking::STATUS_CONFIRMED);

        $this->assertSentOnce('booking.confirmed', 'ĐÃ ĐƯỢC XÁC NHẬN', 'Trần Văn B (Chủ khách sạn)');
    }

    public function test_hotel_cancelling_pending_booking_is_a_rejection(): void
    {
        $booking = $this->bookingFor();
        $this->actingAs($booking->hotel->owner);

        app(BookingStatusService::class)->changeByHotel($booking, Booking::STATUS_CANCELLED);

        $this->assertSentOnce('booking.rejected', 'BOOKING BỊ TỪ CHỐI', 'chưa có quy trình hoàn tự động');
        $this->assertCount(0, $this->sent('booking.cancelled'));
    }

    public function test_customer_cancellation_includes_reason(): void
    {
        $booking = $this->bookingFor('hotel');
        $this->actingAs($booking->user);

        app(BookingCancellationService::class)->cancelByGuest($booking, 'Đổi kế hoạch');

        $this->assertSentOnce('booking.cancelled', 'BOOKING BỊ HỦY', 'Đổi kế hoạch', 'Bên huỷ:</b> Khách hàng');
    }

    public function test_admin_cancellation_and_system_actor(): void
    {
        $booking = $this->bookingFor('hotel');

        $booking->update(['status' => Booking::STATUS_CANCELLED]); // không đăng nhập → hệ thống

        $this->assertSentOnce('booking.cancelled', 'Bên huỷ:</b> Hệ thống');
    }

    public function test_check_in_check_out_and_escrow_release(): void
    {
        Wallet::create(['user_id' => User::factory()->create()->id, 'type' => Wallet::TYPE_ADMIN, 'balance' => 0, 'frozen_balance' => 0]);
        $booking = $this->bookingFor();
        $this->actingAs($booking->hotel->owner);
        $statuses = app(BookingStatusService::class);

        $statuses->changeByHotel($booking, Booking::STATUS_CHECKED_IN);
        $statuses->changeByHotel($booking->fresh(), Booking::STATUS_CHECKED_OUT);

        $this->assertSentOnce('booking.checked_in', 'KHÁCH ĐÃ NHẬN PHÒNG');
        $this->assertSentOnce('booking.checked_out', 'KHÁCH ĐÃ TRẢ PHÒNG');
        $this->assertSentOnce('payment.escrow_released', 'Khách sạn thực nhận:</b> 2.160.000 VNĐ', 'Hoa hồng nền tảng:</b> 200.000 VNĐ');
    }

    public function test_pending_booking_reminder_is_not_repeated(): void
    {
        $booking = $this->bookingFor();
        $booking->forceFill(['created_at' => now()->subDay()])->save();

        Artisan::call('telegram:pending-bookings');
        Artisan::call('telegram:pending-bookings');

        $this->assertSentOnce('booking.pending_overdue', $booking->booking_code);
    }

    // ---------------------------------------------------------------- Finance

    public function test_withdrawal_request_and_refund(): void
    {
        $owner = User::factory()->create(['name' => 'Chủ Mây']);
        Wallet::create(['user_id' => $owner->id, 'type' => Wallet::TYPE_HOTEL, 'balance' => 500_000, 'frozen_balance' => 0]);

        $payout = app(WithdrawalService::class)->request($owner, 200_000);
        $this->assertSentOnce('payout.requested', 'YÊU CẦU RÚT TIỀN', 'Chủ Mây', '200.000 VNĐ');

        $payout->update(['status' => Transaction::STATUS_SUCCESS]);
        $this->assertSentOnce('payout.succeeded', 'CHI TRẢ CHO KHÁCH SẠN THÀNH CÔNG');

        $wallet = Wallet::create(['user_id' => User::factory()->create()->id, 'type' => Wallet::TYPE_CUSTOMER, 'balance' => 0, 'frozen_balance' => 0]);
        Transaction::create(['wallet_id' => $wallet->id, 'type' => Transaction::TYPE_REFUND, 'status' => Transaction::STATUS_SUCCESS, 'net_amount' => 850_000, 'direction' => 'in']);
        $this->assertSentOnce('payment.refund', 'HOÀN TIỀN', '850.000 VNĐ');
    }

    // ---------------------------------------------------------------- System

    public function test_exception_alert_is_throttled(): void
    {
        $e = new \LogicException('boom');

        report($e);
        report($e);

        $this->assertSentOnce('system.exception', 'LỖI HỆ THỐNG', 'LogicException');
        $this->assertStringNotContainsString('boom', $this->sent('system.exception')->first()->html, 'Không đưa thông điệp lỗi (có thể chứa dữ liệu) vào Telegram');
    }

    public function test_failed_queue_job_alert(): void
    {
        $job = \Mockery::mock(\Illuminate\Contracts\Queue\Job::class);
        $job->shouldReceive('resolveName')->andReturn('App\\Jobs\\SendInactivityReminderJob');
        $job->shouldReceive('getQueue')->andReturn('default');

        event(new \Illuminate\Queue\Events\JobFailed('database', $job, new \RuntimeException('x')));

        $this->assertSentOnce('system.queue_failed', 'SendInactivityReminderJob');
    }

    public function test_booking_mail_failure_alert_does_not_break_booking(): void
    {
        $booking = $this->bookingFor('hotel');
        $mailer = \Mockery::mock(\Illuminate\Contracts\Mail\Mailer::class);
        $mailer->shouldReceive('to')->andThrow(new \RuntimeException('smtp down'));
        $this->app->instance(\Illuminate\Contracts\Mail\Mailer::class, $mailer);

        app(\App\Services\Booking\BookingNotifier::class)->sendConfirmation($booking);

        $this->assertSentOnce('system.booking_mail_failed', $booking->booking_code);
    }
}
