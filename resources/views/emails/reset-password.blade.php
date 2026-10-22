@extends('emails.layouts.base')

@php $expire = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire'); @endphp

@section('title', 'Đặt lại mật khẩu CheckIn Nào')
@section('preheader', 'Yêu cầu đặt lại mật khẩu cho tài khoản CheckIn Nào của bạn. Liên kết có hiệu lực trong ' . $expire . ' phút.')
@section('eyebrow', 'Bảo mật tài khoản')

@section('content')
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td class="ck-pad" style="padding:34px 36px 8px;">
                <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td align="center" valign="middle" style="width:56px; height:56px; background-color:#FFF1F2; border-radius:16px; font-size:26px; text-align:center;">🔑</td>
                    </tr>
                </table>
                <h1 class="ck-display ck-h1" style="margin:16px 0 10px; font-size:28px; line-height:34px; font-weight:600; color:#14213D;">Lấy lại chìa khoá cho hành trình của bạn</h1>
                <p style="margin:0; font-size:15px; line-height:24px; color:#4B5563;">Chúng tôi vừa nhận được yêu cầu đặt lại mật khẩu cho tài khoản CheckIn Nào gắn với email này. Bấm nút bên dưới để tạo mật khẩu mới.</p>
            </td>
        </tr>
        <tr>
            <td class="ck-pad" align="center" style="padding:24px 36px 6px;">
                @include('emails.partials.button', ['url' => $url, 'label' => 'Đặt lại mật khẩu', 'color' => '#14213D'])
                <p style="margin:12px 0 0; font-size:12px; color:#6B7280;">Liên kết hết hạn sau <strong style="color:#E11D48;">{{ $expire }} phút</strong> để đảm bảo an toàn.</p>
            </td>
        </tr>
        <tr>
            <td class="ck-pad" style="padding:24px 36px 32px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#FEF3C7; border-radius:12px;">
                    <tr>
                        <td style="padding:12px 16px; font-size:13px; line-height:20px; color:#78350F;">
                            <strong>Không phải bạn yêu cầu?</strong> Bạn có thể bỏ qua email này — mật khẩu hiện tại vẫn được giữ nguyên. Đừng chia sẻ liên kết này cho bất kỳ ai.
                        </td>
                    </tr>
                </table>
                <p style="margin:16px 0 0; padding:14px 16px; background-color:#FBF6EE; border-radius:12px; font-size:12px; line-height:19px; color:#6B7280; word-break:break-all;">
                    Nút không hoạt động? Sao chép liên kết sau vào trình duyệt:<br>
                    <a href="{{ $url }}" style="color:#E11D48;">{{ $url }}</a>
                </p>
            </td>
        </tr>
    </table>
@endsection
