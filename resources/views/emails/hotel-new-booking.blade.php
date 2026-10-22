@extends('emails.layouts.base')

@php
    $hotel = $booking->hotel;
    $room = $booking->roomType;
    $checkIn = \Carbon\Carbon::parse($booking->check_in_date);
    $checkOut = \Carbon\Carbon::parse($booking->check_out_date);
    $nights = max(1, $checkIn->diffInDays($checkOut));
    $money = fn ($v) => '₫' . number_format((float) $v, 0, ',', '.');
    // Đơn cũ có thể chưa lưu subtotal: suy ra từ tổng tiền trừ phí và thuế
    $roomTotal = (float) $booking->subtotal > 0 ? (float) $booking->subtotal : max(0, (float) $booking->total_price - (float) $booking->platform_fee - (float) $booking->tax_amount);
    // Doanh thu cơ sở = tiền phòng + thuế (cùng cách tính khi tạo đơn)
    $hotelAmount = (float) $booking->hotel_amount > 0 ? (float) $booking->hotel_amount : $roomTotal + (float) $booking->tax_amount;
    $isPlatform = $booking->payment_method === 'platform';
@endphp

@section('title', 'Đơn đặt phòng mới ' . $booking->booking_code)
@section('preheader', 'Đơn mới ' . $booking->booking_code . ': ' . $booking->customer_name . ' · ' . ($room->name ?? '') . ' · ' . $checkIn->format('d/m') . ' → ' . $checkOut->format('d/m'))
@section('eyebrow', 'Phiếu đơn đặt phòng mới')

@section('content')
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td class="ck-pad" style="padding:32px 36px 8px;">
                <span style="display:inline-block; background-color:#FEF3C7; color:#92400E; font-size:11px; font-weight:700; letter-spacing:1px; text-transform:uppercase; padding:5px 12px; border-radius:999px;">🔔 Có khách vừa đặt phòng</span>
                <h1 class="ck-display ck-h1" style="margin:12px 0 10px; font-size:28px; line-height:34px; font-weight:600; color:#14213D;">{{ $hotel->name ?? 'Khách sạn của bạn' }} có đơn mới!</h1>
                <p style="margin:0; font-size:15px; line-height:24px; color:#4B5563;">Kính gửi Ban quản lý, CheckIn Nào vừa ghi nhận một đơn đặt phòng cho cơ sở của bạn. Vui lòng kiểm tra quỹ phòng và cập nhật trạng thái đơn sớm để khách yên tâm lên đường.</p>
            </td>
        </tr>
    </table>

    {{-- Tóm tắt nhanh --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td class="ck-pad" style="padding:20px 36px 0;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #E6D5BA; border-radius:16px; background-color:#FFFDF9;">
                    <tr>
                        <td class="ck-stack" valign="top" width="34%" style="padding:16px 18px; border-right:1px dashed #E6D5BA;">
                            <p style="margin:0; font-size:10px; letter-spacing:2px; text-transform:uppercase; color:#6B7280; font-weight:700;">Mã đơn</p>
                            <p style="margin:4px 0 0; font-family:'Courier New', Courier, monospace; font-size:17px; font-weight:700; color:#E11D48;">{{ $booking->booking_code }}</p>
                        </td>
                        <td class="ck-stack" valign="top" width="33%" style="padding:16px 18px; border-right:1px dashed #E6D5BA;">
                            <p style="margin:0; font-size:10px; letter-spacing:2px; text-transform:uppercase; color:#6B7280; font-weight:700;">Lưu trú</p>
                            <p style="margin:4px 0 0; font-size:15px; font-weight:700; color:#14213D;">{{ $checkIn->format('d/m') }} → {{ $checkOut->format('d/m/Y') }}</p>
                            <p style="margin:2px 0 0; font-size:12px; color:#6B7280;">{{ $nights }} đêm</p>
                        </td>
                        <td class="ck-stack" valign="top" width="33%" style="padding:16px 18px;">
                            <p style="margin:0; font-size:10px; letter-spacing:2px; text-transform:uppercase; color:#6B7280; font-weight:700;">Giá trị đơn</p>
                            <p class="ck-display" style="margin:4px 0 0; font-size:20px; font-weight:600; color:#14213D;">{{ $money($booking->total_price) }}</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- Khách hàng & chi tiết --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td class="ck-pad" style="padding:24px 36px 0;">
                <p style="margin:0 0 4px; font-size:10px; letter-spacing:2px; text-transform:uppercase; color:#6B7280; font-weight:700;">Thông tin khách</p>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    @include('emails.partials.row', ['label' => 'Họ tên', 'value' => $booking->customer_name, 'strong' => true])
                    @include('emails.partials.row', ['label' => 'Số điện thoại', 'value' => '<a href="tel:' . e($booking->customer_phone) . '" style="color:#14213D; text-decoration:none;">' . e($booking->customer_phone) . '</a>', 'html' => true])
                    @include('emails.partials.row', ['label' => 'Email', 'value' => '<a href="mailto:' . e($booking->customer_email) . '" style="color:#14213D; text-decoration:none;">' . e($booking->customer_email) . '</a>', 'html' => true])
                    @include('emails.partials.row', ['label' => 'Hạng phòng', 'value' => ($room->name ?? '—') . ' · ' . ($booking->rooms ?: 1) . ' phòng'])
                    @include('emails.partials.row', ['label' => 'Số khách', 'value' => $booking->adults . ' người lớn, ' . (int) $booking->children . ' trẻ em'])
                    @include('emails.partials.row', ['label' => 'Thanh toán', 'value' => $isPlatform ? 'Qua CheckIn Nào (ký quỹ)' : 'Khách trả tại quầy', 'last' => true])
                </table>

                <p class="ck-hand" style="margin:16px 0 0; padding:12px 16px; background-color:#FEF3C7; border-radius:12px; font-size:20px; line-height:24px; color:#78350F;">
                    Ghi chú của khách: “{{ $booking->note ?: 'Không có' }}”
                </p>
            </td>
        </tr>
    </table>

    {{-- Đối soát --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td class="ck-pad" style="padding:22px 36px 0;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#14213D; border-radius:16px;">
                    <tr>
                        <td style="padding:16px 20px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="padding:4px 0; font-size:13px; color:#9CA3AF;">Tiền phòng</td>
                                    <td style="padding:4px 0; font-size:13px; color:#ffffff; text-align:right;">{{ $money($roomTotal) }}</td>
                                </tr>
                                @if((float) $booking->tax_amount > 0)
                                    <tr>
                                        <td style="padding:4px 0; font-size:13px; color:#9CA3AF;">Thuế VAT</td>
                                        <td style="padding:4px 0; font-size:13px; color:#ffffff; text-align:right;">{{ $money($booking->tax_amount) }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td style="padding:10px 0 2px; border-top:1px dashed rgba(255,255,255,0.2); font-size:13px; font-weight:700; color:#ffffff;">{{ $isPlatform ? 'Doanh thu cơ sở nhận (sau kỳ lưu trú)' : 'Thu tại quầy' }}</td>
                                    <td class="ck-display" style="padding:10px 0 2px; border-top:1px dashed rgba(255,255,255,0.2); font-size:20px; font-weight:600; color:#FDE68A; text-align:right;">{{ $money($isPlatform ? $hotelAmount : $booking->total_price) }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td class="ck-pad" align="center" style="padding:26px 36px 34px;">
                @include('emails.partials.button', ['url' => route('hotel.booking.manager'), 'label' => 'Mở trang quản lý đơn', 'color' => '#14213D'])
                <p style="margin:12px 0 0; font-size:12px; color:#6B7280;">Thông tin khách chỉ được dùng để phục vụ kỳ lưu trú này.</p>
            </td>
        </tr>
    </table>
@endsection

@section('footer_note')
    Bạn nhận email này vì là đối tác lưu trú trên CheckIn Nào.
@endsection
