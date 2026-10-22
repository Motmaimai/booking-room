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
    $isPlatform = $booking->payment_method === 'platform';
    $address = collect([$hotel?->address, $hotel?->district, $hotel?->province?->name])->filter()->implode(', ');
@endphp

@section('title', 'Xác nhận đặt phòng ' . $booking->booking_code)
@section('preheader', 'Đặt phòng ' . $booking->booking_code . ' tại ' . ($hotel->name ?? '') . ' · ' . $checkIn->format('d/m') . ' → ' . $checkOut->format('d/m') . ' · ' . $money($booking->total_price))
@section('eyebrow', 'Phiếu xác nhận đặt phòng')

@section('content')
    {{-- Đầu thư --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td class="ck-pad" style="padding:32px 36px 8px;">
                <p class="ck-hand" style="margin:0; font-size:24px; color:#E11D48;">Hành trình đã sẵn sàng ✈</p>
                <h1 class="ck-display ck-h1" style="margin:6px 0 12px; font-size:30px; line-height:36px; font-weight:600; color:#14213D;">Cảm ơn {{ $booking->customer_name }}, đơn của bạn đã được ghi nhận!</h1>
                <p style="margin:0; font-size:15px; line-height:24px; color:#4B5563;">Dưới đây là phiếu xác nhận đặt phòng của bạn. Hãy giữ lại email này và xuất trình mã đặt phòng khi làm thủ tục nhận phòng.</p>
            </td>
        </tr>
    </table>

    {{-- Vé: mã đặt phòng + chặng nhận/trả phòng --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td class="ck-pad" style="padding:22px 36px 0;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#14213D; border-radius:18px;">
                    <tr>
                        <td style="padding:20px 22px 14px; color:#ffffff;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td valign="top">
                                        <p style="margin:0; font-size:10px; letter-spacing:2px; text-transform:uppercase; color:#9CA3AF; font-weight:700;">Mã đặt phòng</p>
                                        <p style="margin:4px 0 0; font-family:'Courier New', Courier, monospace; font-size:22px; letter-spacing:2px; font-weight:700; color:#FDA4AF;">{{ $booking->booking_code }}</p>
                                    </td>
                                    <td valign="top" align="right">
                                        <span style="display:inline-block; border:2px dashed #FDA4AF; border-radius:999px; padding:6px 12px; font-size:11px; font-weight:700; color:#FDA4AF; text-transform:uppercase; letter-spacing:1px;">{{ $booking->status_title }}</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:0 22px;"><div style="border-top:2px dashed rgba(255,255,255,0.18); height:0; line-height:0;">&nbsp;</div></td>
                    </tr>
                    <tr>
                        <td style="padding:16px 22px 20px; color:#ffffff;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td valign="top" width="40%">
                                        <p style="margin:0; font-size:10px; letter-spacing:2px; text-transform:uppercase; color:#9CA3AF; font-weight:700;">Nhận phòng</p>
                                        <p class="ck-display" style="margin:2px 0 0; font-size:26px; font-weight:600; color:#ffffff;">{{ $checkIn->format('d/m/Y') }}</p>
                                        <p style="margin:2px 0 0; font-size:12px; color:#9CA3AF;">{{ \Illuminate\Support\Str::ucfirst($checkIn->locale('vi')->translatedFormat('l')) }}@if($hotel?->checkin_time) · từ {{ substr($hotel->checkin_time, 0, 5) }}@endif</p>
                                    </td>
                                    <td valign="middle" align="center" width="20%" style="font-size:12px; color:#FDA4AF; font-weight:700;">
                                        ✈<br><span style="color:#9CA3AF;">{{ $nights }} đêm</span>
                                    </td>
                                    <td valign="top" width="40%" align="right">
                                        <p style="margin:0; font-size:10px; letter-spacing:2px; text-transform:uppercase; color:#9CA3AF; font-weight:700;">Trả phòng</p>
                                        <p class="ck-display" style="margin:2px 0 0; font-size:26px; font-weight:600; color:#ffffff;">{{ $checkOut->format('d/m/Y') }}</p>
                                        <p style="margin:2px 0 0; font-size:12px; color:#9CA3AF;">{{ \Illuminate\Support\Str::ucfirst($checkOut->locale('vi')->translatedFormat('l')) }}@if($hotel?->checkout_time) · trước {{ substr($hotel->checkout_time, 0, 5) }}@endif</p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- Thông tin chỗ nghỉ & khách --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td class="ck-pad" style="padding:24px 36px 0;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td class="ck-stack" valign="top" width="50%" style="padding-right:10px;">
                            <p style="margin:0 0 6px; font-size:10px; letter-spacing:2px; text-transform:uppercase; color:#6B7280; font-weight:700;">Chỗ nghỉ</p>
                            <p class="ck-display" style="margin:0; font-size:18px; font-weight:600; color:#14213D;">{{ $hotel->name ?? '—' }}</p>
                            @if($address)<p style="margin:4px 0 0; font-size:13px; line-height:19px; color:#4B5563;">📍 {{ $address }}</p>@endif
                            @if($hotel?->phone)<p style="margin:4px 0 0; font-size:13px; color:#4B5563;">☎ <a href="tel:{{ $hotel->phone }}" style="color:#14213D; text-decoration:none; font-weight:600;">{{ $hotel->phone }}</a></p>@endif
                        </td>
                        <td class="ck-stack ck-stack-gap" valign="top" width="50%" style="padding-left:10px;">
                            <p style="margin:0 0 6px; font-size:10px; letter-spacing:2px; text-transform:uppercase; color:#6B7280; font-weight:700;">Khách lưu trú</p>
                            <p style="margin:0; font-size:15px; font-weight:700; color:#14213D;">{{ $booking->customer_name }}</p>
                            <p style="margin:4px 0 0; font-size:13px; line-height:19px; color:#4B5563;">{{ $booking->customer_phone }}<br>{{ $booking->customer_email }}</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- Bảng chi tiết như hoá đơn --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td class="ck-pad" style="padding:24px 36px 0;">
                <p style="margin:0 0 4px; font-size:10px; letter-spacing:2px; text-transform:uppercase; color:#6B7280; font-weight:700;">Chi tiết đặt phòng</p>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    @include('emails.partials.row', ['label' => 'Hạng phòng', 'value' => $room->name ?? '—'])
                    @include('emails.partials.row', ['label' => 'Số khách', 'value' => $booking->adults . ' người lớn' . ($booking->children ? ', ' . $booking->children . ' trẻ em' : '')])
                    @include('emails.partials.row', ['label' => 'Số phòng × số đêm', 'value' => ($booking->rooms ?: 1) . ' phòng × ' . $nights . ' đêm'])
                    @include('emails.partials.row', ['label' => 'Thanh toán', 'value' => $isPlatform ? 'Qua CheckIn Nào (chuyển khoản)' : 'Tại khách sạn khi nhận phòng', 'last' => true])
                </table>

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:14px; background-color:#FFFDF9; border:1px solid #E6D5BA; border-radius:14px;">
                    <tr>
                        <td style="padding:6px 18px 4px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                @include('emails.partials.row', ['label' => 'Tiền phòng (' . $nights . ' đêm)', 'value' => $money($roomTotal)])
                                @if((float) $booking->platform_fee > 0)
                                    @include('emails.partials.row', ['label' => 'Phí dịch vụ', 'value' => $money($booking->platform_fee)])
                                @endif
                                @if((float) $booking->tax_amount > 0)
                                    @include('emails.partials.row', ['label' => 'Thuế VAT', 'value' => $money($booking->tax_amount)])
                                @endif
                                <tr>
                                    <td style="padding:14px 0 12px; font-size:14px; font-weight:700; color:#14213D;">Tổng thanh toán</td>
                                    <td class="ck-display" style="padding:14px 0 12px; font-size:24px; font-weight:600; color:#E11D48; text-align:right;">{{ $money($booking->total_price) }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>

                @if($booking->note)
                    <p class="ck-hand" style="margin:16px 0 0; padding:12px 16px; background-color:#FEF3C7; border-radius:12px; font-size:20px; line-height:24px; color:#78350F;">“{{ $booking->note }}”</p>
                @endif
            </td>
        </tr>
    </table>

    {{-- Bước tiếp theo --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td class="ck-pad" style="padding:26px 36px 8px;">
                <p style="margin:0 0 8px; font-size:10px; letter-spacing:2px; text-transform:uppercase; color:#6B7280; font-weight:700;">Bước tiếp theo</p>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:14px; line-height:21px; color:#374151;">
                    <tr><td valign="top" width="26" style="padding:4px 0; color:#F43F5E; font-weight:700;">1</td><td style="padding:4px 0;">{{ $isPlatform ? 'Khoản thanh toán được ký quỹ an toàn trên CheckIn Nào cho tới khi bạn hoàn tất kỳ lưu trú.' : 'Bạn sẽ thanh toán trực tiếp tại quầy lễ tân khi nhận phòng.' }}</td></tr>
                    <tr><td valign="top" width="26" style="padding:4px 0; color:#F43F5E; font-weight:700;">2</td><td style="padding:4px 0;">Cơ sở lưu trú có thể liên hệ với bạn qua số điện thoại đã đăng ký để xác nhận giờ đến.</td></tr>
                    <tr><td valign="top" width="26" style="padding:4px 0; color:#F43F5E; font-weight:700;">3</td><td style="padding:4px 0;">Mang theo CCCD/hộ chiếu và mã đặt phòng khi làm thủ tục nhận phòng.</td></tr>
                </table>
            </td>
        </tr>
        <tr>
            <td class="ck-pad" align="center" style="padding:18px 36px 34px;">
                @include('emails.partials.button', ['url' => route('user.my-bookings'), 'label' => 'Xem chuyến đi của tôi'])
                @if($hotel?->slug)
                    <p style="margin:14px 0 0; font-size:13px;"><a href="{{ route('hotel.detail', $hotel->slug) }}" style="color:#E11D48; font-weight:600;">Xem lại trang chỗ nghỉ →</a></p>
                @endif
            </td>
        </tr>
    </table>
@endsection

@section('footer_note')
    Cần thay đổi hoặc huỷ đơn? Vào mục “Chuyến đi của tôi” hoặc trả lời email <a href="mailto:vietnamcong.it@gmail.com" style="color:#E11D48;">vietnamcong.it@gmail.com</a> kèm mã đặt phòng {{ $booking->booking_code }}.
@endsection
