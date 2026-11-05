<?php

namespace App\Services\Telegram\Messages;

use App\Models\Booking;
use App\Services\Telegram\ActorResolver;
use App\Services\Telegram\TelegramChannel;
use App\Services\Telegram\TelegramFormat as F;
use App\Services\Telegram\TelegramLinks;
use App\Services\Telegram\TelegramMessage;
use Illuminate\Support\Collection;

/**
 * Tin nhắn nghiệp vụ đặt phòng. Số tiền lấy từ snapshot đã lưu trong đơn (không tính lại).
 */
class BookingMessages
{
    private const PAYMENT_METHODS = [
        'platform' => 'Thanh toán qua nền tảng (VietQR, ký quỹ)',
        'hotel' => 'Thanh toán tại khách sạn',
    ];

    public function created(Booking $booking): TelegramMessage
    {
        $booking->loadMissing(['hotel.owner', 'roomType']);
        $isPlatform = $booking->payment_method === 'platform';

        $html = F::lines([
            F::title('🔔', 'Booking mới'),
            '',
            ['🆔 Mã đơn:', $booking->booking_code],
            F::section('👤 KHÁCH HÀNG'),
            ['- Họ tên:', $booking->customer_name],
            ['- Email:', $booking->customer_email],
            ['- Số điện thoại:', $booking->customer_phone],
            F::section('🏨 CƠ SỞ LƯU TRÚ'),
            ['- Khách sạn:', $booking->hotel?->name],
            ['- Chủ khách sạn:', $booking->hotel?->owner?->name],
            F::section('🛏️ THÔNG TIN ĐẶT PHÒNG'),
            ['- Loại phòng:', $booking->roomType?->name],
            ['- Số phòng:', $booking->rooms],
            ['- Nhận phòng:', F::date($booking->check_in_date)],
            ['- Trả phòng:', F::date($booking->check_out_date)],
            ['- Số đêm:', $booking->total_nights],
            ['- Số khách:', $this->guests($booking)],
            ['- Ghi chú:', F::excerpt($booking->note, 200)],
            F::section('💰 TÀI CHÍNH'),
            ['- Tiền phòng:', F::money($booking->subtotal)],
            (float) $booking->platform_fee > 0 ? ['- Phí nền tảng:', F::money($booking->platform_fee)] : null,
            (float) $booking->tax_amount > 0 ? ['- Thuế:', F::money($booking->tax_amount)] : null,
            ['- Tổng tiền:', F::money($booking->total_price)],
            ['- Phương thức:', self::PAYMENT_METHODS[$booking->payment_method] ?? $booking->payment_method],
            ['- Thanh toán:', $isPlatform ? 'Chờ khách chuyển khoản VietQR (tiền giữ ký quỹ)' : 'Khách thanh toán tại khách sạn'],
            ['- Trạng thái booking:', $booking->status_title],
            '',
            ['🕒 Thời gian đặt:', F::date($booking->created_at, 'H:i d/m/Y')],
        ]);

        return new TelegramMessage(TelegramChannel::BOOKING, 'booking.created', $html, $this->buttons($booking), "booking.created:{$booking->id}");
    }

    public function confirmed(Booking $booking, string $actor): TelegramMessage
    {
        return $this->statusMessage($booking, '✅', 'Booking đã được xác nhận', 'booking.confirmed', [
            ['💰 Tổng tiền:', F::money($booking->total_price)],
            ['💳 Phương thức:', self::PAYMENT_METHODS[$booking->payment_method] ?? $booking->payment_method],
            ['👨‍💼 Người xác nhận:', $actor],
            ['📌 Trạng thái:', $booking->status_title],
        ]);
    }

    /**
     * Huỷ đơn. Hệ thống không có trạng thái "từ chối" riêng: chủ khách sạn huỷ đơn đang chờ xác nhận được báo là "từ chối".
     */
    public function cancelled(Booking $booking, string $actorRole, string $actor, ?string $previousStatus): TelegramMessage
    {
        $rejected = $actorRole === ActorResolver::HOTEL && $previousStatus === Booking::STATUS_PENDING;
        $escrowHeld = $booking->payment_method === 'platform' && is_null($booking->escrow_released_at);

        return $this->statusMessage(
            $booking,
            $rejected ? '❌' : '⚠️',
            $rejected ? 'Booking bị từ chối' : 'Booking bị hủy',
            $rejected ? 'booking.rejected' : 'booking.cancelled',
            [
                ['💰 Giá trị booking:', F::money($booking->total_price)],
                $escrowHeld ? '💸 Hoàn tiền: <i>chưa có quy trình hoàn tự động — tiền ký quỹ vẫn đang giữ, cần xử lý thủ công</i>' : null,
                ['📝 Lý do:', $this->cancelReason($booking)],
                ['👨‍💼 Người xử lý:', $actor],
                ['🙋 Bên huỷ:', ActorResolver::LABELS[$actorRole] ?? null],
                ['↩️ Trạng thái trước đó:', $previousStatus ? (Booking::getStatus()[$previousStatus] ?? $previousStatus) : null],
            ],
        );
    }

    public function checkedIn(Booking $booking, string $actor): TelegramMessage
    {
        return $this->statusMessage($booking, '🛎️', 'Khách đã nhận phòng', 'booking.checked_in', [
            ['🕒 Lúc:', F::date($booking->checked_in_at ?? now(), 'H:i d/m/Y')],
            ['👨‍💼 Cập nhật bởi:', $actor],
        ]);
    }

    public function checkedOut(Booking $booking, string $actor): TelegramMessage
    {
        return $this->statusMessage($booking, '🧳', 'Khách đã trả phòng', 'booking.checked_out', [
            ['💰 Tổng tiền:', F::money($booking->total_price)],
            ['🕒 Lúc:', F::date($booking->checked_out_at ?? now(), 'H:i d/m/Y')],
            ['👨‍💼 Cập nhật bởi:', $actor],
            $booking->payment_method === 'platform' && is_null($booking->escrow_released_at) && is_null($booking->checked_out_at)
                ? '⚠️ <i>Trả phòng không qua trang quản lý của khách sạn — ký quỹ chưa được giải ngân</i>'
                : null,
        ]);
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     */
    public function pendingOverdue(Collection $bookings, int $hours): TelegramMessage
    {
        $lines = $bookings->take(15)->map(fn (Booking $b) => '• <b>'.F::e($b->booking_code).'</b> — '
            .F::e($b->hotel?->name).' — '.F::e($b->customer_name).' — chờ từ '.F::e(F::date($b->created_at, 'H:i d/m')));

        $html = F::lines([
            F::title('⏰', 'Booking chờ xác nhận quá hạn'),
            '',
            '📌 Có <b>'.$bookings->count().'</b> đơn chờ xác nhận quá '.$hours.' giờ:',
            $lines->implode("\n"),
            $bookings->count() > 15 ? '… và '.($bookings->count() - 15).' đơn khác' : null,
        ]);

        return new TelegramMessage(
            TelegramChannel::BOOKING,
            'booking.pending_overdue',
            $html,
            F::buttons([F::button('📋 Danh sách đơn chờ', TelegramLinks::adminIndex('booking', ['status' => ['value' => Booking::STATUS_PENDING]]))]),
            'booking.pending_overdue:'.md5($bookings->pluck('id')->sort()->implode(',')),
        );
    }

    /**
     * @param  array<int, string|array|null>  $extra
     */
    private function statusMessage(Booking $booking, string $emoji, string $title, string $event, array $extra): TelegramMessage
    {
        $booking->loadMissing(['hotel', 'roomType']);

        $html = F::lines([
            F::title($emoji, $title),
            '',
            ['🆔 Mã đơn:', $booking->booking_code],
            ['🏨 Khách sạn:', $booking->hotel?->name],
            ['🛏️ Loại phòng:', $booking->roomType?->name],
            ['👤 Khách hàng:', $booking->customer_name],
            ['📅 Nhận phòng:', F::date($booking->check_in_date)],
            ['📅 Trả phòng:', F::date($booking->check_out_date)],
            ...$extra,
            '',
            ['🕒 Thời gian:', F::now()],
        ]);

        return new TelegramMessage(TelegramChannel::BOOKING, $event, $html, $this->buttons($booking), "{$event}:{$booking->id}");
    }

    /**
     * @return array<int, array{text: string, url: string}>
     */
    private function buttons(Booking $booking): array
    {
        return F::buttons([
            F::button('🔍 Xem booking', TelegramLinks::admin('booking', $booking->id)),
            F::button('🏨 Mở quản trị booking', TelegramLinks::adminIndex('booking')),
        ]);
    }

    private function guests(Booking $booking): string
    {
        return $booking->adults.' người lớn'.($booking->children ? ', '.$booking->children.' trẻ em' : '');
    }

    private function cancelReason(Booking $booking): ?string
    {
        if (preg_match('/LÝ DO HỦY:\s*(.*?)\s*\|/u', (string) $booking->note, $match)) {
            return F::excerpt($match[1], 200);
        }

        return null;
    }
}
