@extends('emails.layouts.base')

@php
    $hotel = $booking->hotel;
    $room = $booking->roomType;
    $checkIn = \Carbon\Carbon::parse($booking->check_in_date);
    $checkOut = \Carbon\Carbon::parse($booking->check_out_date);
    $nights = max(1, $checkIn->diffInDays($checkOut));
    $daysLeft = max(0, (int) now()->startOfDay()->diffInDays($checkIn->copy()->startOfDay(), false));
    $isCustomer = $recipientType === 'customer';
    $address = collect([$hotel?->address, $hotel?->district, $hotel?->province?->name])->filter()->implode(', ');
    $mapUrl = $hotel && $hotel->lat && $hotel->lng
        ? 'https://www.google.com/maps/search/?api=1&query=' . $hotel->lat . ',' . $hotel->lng
        : ($address ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode(($hotel->name ?? '') . ', ' . $address) : null);
@endphp

@section('title', ($isCustomer ? 'Sắp tới ngày nhận phòng' : 'Khách sắp nhận phòng') . ' #' . $booking->booking_code)
@section('preheader', ($isCustomer ? 'Còn ' . $daysLeft . ' ngày nữa là tới ngày nhận phòng tại ' : 'Khách ' . $booking->customer_name . ' sắp nhận phòng tại ') . ($hotel->name ?? '') . ' (' . $checkIn->format('d/m') . ')')
@section('eyebrow', $isCustomer ? 'Nhắc lịch lên đường' : 'Nhắc lịch đón khách')

@section('content')
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td class="ck-pad" style="padding:32px 36px 8px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td valign="top">
                            @if($isCustomer)
                                <p class="ck-hand" style="margin:0; font-size:24px; color:#E11D48;">Xếp balo thôi nào!</p>
                                <h1 class="ck-display ck-h1" style="margin:6px 0 10px; font-size:28px; line-height:34px; font-weight:600; color:#14213D;">Chào {{ $booking->customer_name }}, chuyến đi của bạn sắp bắt đầu</h1>
                                <p style="margin:0; font-size:15px; line-height:24px; color:#4B5563;">Lịch nhận phòng tại <strong style="color:#14213D;">{{ $hotel->name ?? '' }}</strong> đã gần kề. Kiểm tra lại thông tin bên dưới để hành trình thật suôn sẻ nhé.</p>
                            @else
                                <p class="ck-hand" style="margin:0; font-size:24px; color:#E11D48;">Chuẩn bị đón khách</p>
                                <h1 class="ck-display ck-h1" style="margin:6px 0 10px; font-size:28px; line-height:34px; font-weight:600; color:#14213D;">Kính gửi Ban quản lý {{ $hotel->name ?? '' }}</h1>
                                <p style="margin:0; font-size:15px; line-height:24px; color:#4B5563;">Có đơn đặt phòng sắp đến ngày nhận phòng. Vui lòng chuẩn bị phòng chu đáo và liên hệ khách nếu cần xác nhận giờ đến.</p>
                            @endif
                        </td>
                        <td valign="top" align="right" width="96" class="ck-hide-sm" style="padding-left:12px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td align="center" valign="middle" style="width:86px; height:86px; border:2px dashed #F43F5E; border-radius:43px; color:#E11D48; text-align:center;">
                                        <span class="ck-display" style="display:block; font-size:30px; line-height:32px; font-weight:600;">{{ $daysLeft }}</span>
                                        <span style="display:block; font-size:9px; letter-spacing:1.5px; text-transform:uppercase; font-weight:700;">{{ $daysLeft === 0 ? 'Hôm nay' : 'ngày nữa' }}</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td class="ck-pad" style="padding:20px 36px 0;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#14213D; border-radius:18px;">
                    <tr>
                        <td style="padding:18px 22px; color:#ffffff;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td valign="top" width="40%">
                                        <p style="margin:0; font-size:10px; letter-spacing:2px; text-transform:uppercase; color:#9CA3AF; font-weight:700;">Nhận phòng</p>
                                        <p class="ck-display" style="margin:2px 0 0; font-size:24px; font-weight:600;">{{ $checkIn->format('d/m/Y') }}</p>
                                        @if($hotel?->checkin_time)<p style="margin:2px 0 0; font-size:12px; color:#9CA3AF;">từ {{ substr($hotel->checkin_time, 0, 5) }}</p>@endif
                                    </td>
                                    <td valign="middle" align="center" width="20%" style="font-size:12px; color:#FDA4AF; font-weight:700;">✈<br><span style="color:#9CA3AF;">{{ $nights }} đêm</span></td>
                                    <td valign="top" width="40%" align="right">
                                        <p style="margin:0; font-size:10px; letter-spacing:2px; text-transform:uppercase; color:#9CA3AF; font-weight:700;">Trả phòng</p>
                                        <p class="ck-display" style="margin:2px 0 0; font-size:24px; font-weight:600;">{{ $checkOut->format('d/m/Y') }}</p>
                                        @if($hotel?->checkout_time)<p style="margin:2px 0 0; font-size:12px; color:#9CA3AF;">trước {{ substr($hotel->checkout_time, 0, 5) }}</p>@endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>

                <p style="margin:22px 0 4px; font-size:10px; letter-spacing:2px; text-transform:uppercase; color:#6B7280; font-weight:700;">Thông tin đặt phòng · #{{ $booking->booking_code }}</p>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    @include('emails.partials.row', ['label' => 'Khách hàng', 'value' => $booking->customer_name, 'strong' => true])
                    @include('emails.partials.row', ['label' => 'Số điện thoại', 'value' => $booking->customer_phone])
                    @include('emails.partials.row', ['label' => 'Hạng phòng', 'value' => $room->name ?? '—'])
                    @include('emails.partials.row', ['label' => 'Số lượng', 'value' => ($booking->rooms ?: 1) . ' phòng · ' . $booking->adults . ' người lớn' . ($booking->children ? ', ' . $booking->children . ' trẻ em' : '')])
                    @if($isCustomer && $address)
                        @include('emails.partials.row', ['label' => 'Địa chỉ', 'value' => $address, 'last' => true])
                    @else
                        @include('emails.partials.row', ['label' => 'Thanh toán', 'value' => $booking->payment_method === 'platform' ? 'Qua CheckIn Nào' : 'Tại quầy khi nhận phòng', 'last' => true])
                    @endif
                </table>
            </td>
        </tr>
    </table>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td class="ck-pad" style="padding:22px 36px 0;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#FEF3C7; border-radius:14px;">
                    <tr>
                        <td style="padding:14px 18px; font-size:14px; line-height:22px; color:#78350F;">
                            <p class="ck-hand" style="margin:0 0 4px; font-size:21px;">{{ $isCustomer ? 'Danh sách mang theo' : 'Việc cần chuẩn bị' }}</p>
                            @if($isCustomer)
                                ✔ CCCD/hộ chiếu để làm thủ tục nhận phòng<br>
                                ✔ Mã đặt phòng <strong>{{ $booking->booking_code }}</strong><br>
                                ✔ Sạc dự phòng, áo khoác và một tâm thế thật chill
                            @else
                                ✔ Kiểm tra phòng sạch sẽ, đủ tiện nghi theo hạng phòng<br>
                                ✔ Liên hệ khách xác nhận giờ đến nếu cần<br>
                                ✔ Cập nhật trạng thái “Đã nhận phòng” khi khách tới
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td class="ck-pad" align="center" style="padding:26px 36px 34px;">
                @if($isCustomer)
                    @include('emails.partials.button', ['url' => route('user.my-bookings'), 'label' => 'Xem chuyến đi của tôi'])
                    @if($mapUrl)
                        <p style="margin:14px 0 0; font-size:13px;"><a href="{{ $mapUrl }}" style="color:#E11D48; font-weight:600;">Chỉ đường tới chỗ nghỉ →</a></p>
                    @endif
                @else
                    @include('emails.partials.button', ['url' => route('hotel.booking.manager'), 'label' => 'Mở trang quản lý đơn', 'color' => '#14213D'])
                @endif
            </td>
        </tr>
    </table>
@endsection

@section('footer_note')
    Đây là email tự động từ hệ thống CheckIn Nào, vui lòng không trả lời trực tiếp thư này.
@endsection
