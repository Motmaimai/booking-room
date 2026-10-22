@extends('emails.layouts.base')

@section('title', 'Cộng đồng CheckIn Nào đang nhớ bạn')
@section('preheader', 'Đã một tuần rồi đó! Ghé lại xem những góc check-in mới và lên kế hoạch cho chuyến đi tiếp theo nhé.')
@section('eyebrow', 'Bưu thiếp gửi bạn')

@section('content')
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td class="ck-pad" style="padding:32px 36px 8px;">
                <p class="ck-hand" style="margin:0; font-size:26px; color:#E11D48;">Hey {{ $user->name }}, lâu rồi không gặp!</p>
                <h1 class="ck-display ck-h1" style="margin:6px 0 12px; font-size:30px; line-height:36px; font-weight:600; color:#14213D;">Cuốn sổ check-in đang chờ trang tiếp theo của bạn 🏕️</h1>
                <p style="margin:0; font-size:15px; line-height:24px; color:#4B5563;">Đã khoảng một tuần kể từ lần cuối bạn ghé CheckIn Nào. Cộng đồng vẫn đang chia sẻ những toạ độ săn mây, cung đường đẹp và chỗ nghỉ xinh — thiếu mỗi câu chuyện của bạn thôi!</p>
            </td>
        </tr>
    </table>

    {{-- Bưu thiếp "có gì mới" --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td class="ck-pad" style="padding:22px 36px 0;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#FFFDF9; border:1px solid #E6D5BA; border-radius:18px;">
                    <tr>
                        <td style="padding:18px 20px;">
                            <p class="ck-hand" style="margin:0 0 8px; font-size:22px; color:#14213D;">Có gì mới trên tường check-in?</p>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:14px; line-height:21px; color:#374151;">
                                <tr><td width="28" valign="top" style="padding:5px 0;">📍</td><td style="padding:5px 0;">Nhiều góc check-in hoang sơ mới vừa được các đồng phượt ghim lên.</td></tr>
                                <tr><td width="28" valign="top" style="padding:5px 0;">🗺️</td><td style="padding:5px 0;">Lịch trình thực tế để bạn “copy” cho chuyến đi sắp tới.</td></tr>
                                <tr><td width="28" valign="top" style="padding:5px 0;">🛏️</td><td style="padding:5px 0;">Chỗ nghỉ xinh xắn, đặt nhanh và thanh toán ký quỹ an toàn.</td></tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td class="ck-pad" align="center" style="padding:26px 36px 10px;">
                @include('emails.partials.button', ['url' => route('home'), 'label' => 'Quay lại CheckIn Nào ngay'])
            </td>
        </tr>
        <tr>
            <td class="ck-pad" align="center" style="padding:8px 36px 32px; font-size:13px;">
                <a href="{{ route('place.index') }}" style="color:#14213D; font-weight:600; text-decoration:none;">Khám phá địa điểm</a>
                <span style="color:#D1D5DB;">&nbsp;·&nbsp;</span>
                <a href="{{ route('itinerary.index') }}" style="color:#14213D; font-weight:600; text-decoration:none;">Sổ lịch trình</a>
                <span style="color:#D1D5DB;">&nbsp;·&nbsp;</span>
                <a href="{{ route('user.places.create') }}" style="color:#E11D48; font-weight:700; text-decoration:none;">Đăng bài mới</a>
            </td>
        </tr>
    </table>
@endsection

@section('footer_note')
    Bạn nhận email này vì là thành viên CheckIn Nào và đã một thời gian chưa ghé thăm.
@endsection
