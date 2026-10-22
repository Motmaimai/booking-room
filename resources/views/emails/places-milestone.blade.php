@extends('emails.layouts.base')

@section('title', 'Cột mốc mới của bạn trên CheckIn Nào')
@section('preheader', 'Các địa điểm bạn chia sẻ đã đạt ' . number_format($totalViews) . ' lượt xem. Cảm ơn bạn đã truyền cảm hứng xê dịch!')
@section('eyebrow', 'Huy hiệu cột mốc')

@section('content')
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td class="ck-pad" align="center" style="padding:34px 36px 8px; text-align:center;">
                <p class="ck-hand" style="margin:0; font-size:26px; color:#E11D48;">Chúc mừng {{ $user->name }}! 🎉</p>
                <h1 class="ck-display ck-h1" style="margin:6px 0 12px; font-size:30px; line-height:36px; font-weight:600; color:#14213D;">Những góc check-in của bạn đang được cả cộng đồng ghé xem</h1>
            </td>
        </tr>
        <tr>
            <td align="center" style="padding:14px 36px 6px;">
                <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td align="center" valign="middle" style="width:170px; height:170px; border:3px dashed #F43F5E; border-radius:85px; background-color:#FFF1F2; text-align:center; color:#E11D48;">
                            <span style="display:block; font-size:10px; letter-spacing:2px; text-transform:uppercase; font-weight:700;">Tổng lượt xem</span>
                            <span class="ck-display" style="display:block; font-size:40px; line-height:46px; font-weight:600; color:#14213D;">{{ number_format($totalViews) }}</span>
                            <span style="display:block; font-size:10px; letter-spacing:2px; text-transform:uppercase; font-weight:700;">👀 lượt</span>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td class="ck-pad" style="padding:22px 36px 6px; font-size:15px; line-height:24px; color:#4B5563; text-align:center;">
                <p style="margin:0 0 10px;">Đây là một cột mốc thật ấn tượng! Những chia sẻ của bạn đã giúp rất nhiều người có chuyến đi trọn vẹn hơn.</p>
                <p style="margin:0;">Cảm ơn bạn đã đồng hành cùng CheckIn Nào — hãy tiếp tục ghim thêm những toạ độ mới để cùng lan toả đam mê xê dịch nhé!</p>
            </td>
        </tr>
        <tr>
            <td class="ck-pad" align="center" style="padding:24px 36px 34px;">
                @include('emails.partials.button', ['url' => route('user.profile', $user->id), 'label' => 'Xem hồ sơ & địa điểm của bạn'])
                <p style="margin:12px 0 0; font-size:13px;"><a href="{{ route('user.places.create') }}" style="color:#E11D48; font-weight:600;">Ghim địa điểm tiếp theo →</a></p>
            </td>
        </tr>
    </table>
@endsection

@section('footer_note')
    Bạn nhận email này vì vừa đạt cột mốc đóng góp mới trên CheckIn Nào.
@endsection
