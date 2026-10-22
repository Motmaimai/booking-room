@extends('emails.layouts.base')

@section('title', 'Chào mừng bạn đến với CheckIn Nào')
@section('preheader', 'Chỉ còn một bước nữa thôi — xác thực email để bắt đầu ghim những góc check-in đầu tiên!')
@section('eyebrow', 'Tấm vé chào mừng')

@section('content')
    {{-- Bưu thiếp chào mừng --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td style="background-color:#14213D; border-radius:22px 22px 0 0; padding:34px 36px 30px;" class="ck-pad">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td valign="top">
                            <p class="ck-hand" style="margin:0; font-size:26px; color:#FDA4AF;">Xin chào {{ $user->name }}!</p>
                            <h1 class="ck-display ck-h1" style="margin:6px 0 10px; font-size:32px; line-height:38px; font-weight:600; color:#ffffff;">Chào mừng bạn đến với cuốn sổ check-in chung 🎒</h1>
                            <p style="margin:0; font-size:15px; line-height:24px; color:#CBD5E1;">Hàng nghìn góc ảnh đẹp, lịch trình thực tế và chỗ nghỉ xinh xắn đang chờ bạn khám phá cùng cộng đồng xê dịch.</p>
                        </td>
                        <td valign="top" align="right" width="100" class="ck-hide-sm" style="padding-left:14px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td align="center" valign="middle" style="width:90px; height:90px; border:2px dashed #FDA4AF; border-radius:45px; color:#FDA4AF; text-align:center;">
                                        <span style="display:block; font-size:24px; line-height:28px;">🎟</span>
                                        <span style="display:block; font-size:9px; letter-spacing:1.5px; text-transform:uppercase; font-weight:700;">Welcome</span>
                                        <span style="display:block; font-size:8px; letter-spacing:1px; color:#94A3B8;">{{ date('d.m.Y') }}</span>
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
            <td class="ck-pad" style="padding:30px 36px 6px;">
                <p style="margin:0 0 6px; font-size:15px; line-height:24px; color:#374151;">Chỉ còn <strong style="color:#14213D;">một bước nữa</strong>: xác thực địa chỉ email để kích hoạt tài khoản và mở khoá toàn bộ tính năng.</p>
            </td>
        </tr>
        <tr>
            <td class="ck-pad" align="center" style="padding:18px 36px 8px;">
                @include('emails.partials.button', ['url' => $url, 'label' => 'Xác thực email & bắt đầu hành trình'])
                <p style="margin:12px 0 0; font-size:12px; color:#6B7280;">Liên kết có hiệu lực trong {{ config('auth.verification.expire', 60) }} phút.</p>
            </td>
        </tr>
    </table>

    {{-- 3 bước làm quen --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td class="ck-pad" style="padding:26px 36px 4px;">
                <p style="margin:0 0 12px; font-size:10px; letter-spacing:2px; text-transform:uppercase; color:#6B7280; font-weight:700;">Lịch trình làm quen</p>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        @foreach([
                            ['📸', 'Ghim góc check-in', 'Dán những bức ảnh đẹp nhất vào cuốn sổ chung của cộng đồng.', route('user.places.create')],
                            ['🗺️', 'Lên lịch trình', 'Gom các điểm đến thành một hành trình cho chuyến đi tới.', route('itinerary.index')],
                            ['🛏️', 'Đặt chỗ nghỉ', 'Chọn chỗ ngả lưng giá tốt, thanh toán ký quỹ an toàn.', route('hotel.index')],
                        ] as $i => [$icon, $t, $d, $link])
                            <td class="ck-stack {{ $i ? 'ck-stack-gap' : '' }}" valign="top" width="33%" style="{{ $i ? 'padding-left:8px;' : '' }} {{ $i < 2 ? 'padding-right:8px;' : '' }}">
                                <a href="{{ $link }}" style="display:block; text-decoration:none; background-color:#FFFDF9; border:1px solid #E6D5BA; border-radius:16px; padding:16px;">
                                    <span style="display:block; font-size:24px;">{{ $icon }}</span>
                                    <span style="display:block; margin-top:6px; font-size:11px; font-weight:700; color:#E11D48;">0{{ $i + 1 }}</span>
                                    <span style="display:block; margin-top:2px; font-size:14px; font-weight:700; color:#14213D;">{{ $t }}</span>
                                    <span style="display:block; margin-top:4px; font-size:12px; line-height:18px; color:#6B7280;">{{ $d }}</span>
                                </a>
                            </td>
                        @endforeach
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td class="ck-pad" style="padding:22px 36px 32px;">
                <p style="margin:0; padding:14px 16px; background-color:#FBF6EE; border-radius:12px; font-size:12px; line-height:19px; color:#6B7280; word-break:break-all;">
                    Nút không hoạt động? Sao chép liên kết sau vào trình duyệt:<br>
                    <a href="{{ $url }}" style="color:#E11D48;">{{ $url }}</a>
                </p>
                <p style="margin:14px 0 0; font-size:12px; line-height:19px; color:#9CA3AF;">Nếu bạn không đăng ký tài khoản CheckIn Nào, hãy bỏ qua email này.</p>
            </td>
        </tr>
    </table>
@endsection
