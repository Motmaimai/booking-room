{{--
    Khung email dùng chung của CheckIn Nào.
    Viết bằng bảng + style inline để hiển thị ổn định trên Gmail, Outlook, Apple Mail.
    Các section: title, preheader, eyebrow, content, footer_note (tuỳ chọn).
--}}
<!DOCTYPE html>
<html lang="vi" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>@yield('title', 'CheckIn Nào')</title>
    <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@600&family=Fraunces:opsz,wght@9..144,600&display=swap" rel="stylesheet">
    <style>
        body { margin: 0 !important; padding: 0 !important; width: 100% !important; background-color: #FBF6EE; }
        table { border-collapse: separate; border-spacing: 0; mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        img { border: 0; line-height: 100%; outline: none; text-decoration: none; -ms-interpolation-mode: bicubic; }
        a { color: #E11D48; }
        .ck-display { font-family: 'Fraunces', Georgia, 'Times New Roman', serif; }
        .ck-hand { font-family: 'Caveat', 'Segoe Print', 'Comic Sans MS', cursive; }
        @media only screen and (max-width: 620px) {
            .ck-container { width: 100% !important; }
            .ck-pad { padding-left: 20px !important; padding-right: 20px !important; }
            .ck-stack { display: block !important; width: 100% !important; box-sizing: border-box; border-right: 0 !important; }
            .ck-stack-gap { padding-top: 14px !important; padding-left: 0 !important; }
            .ck-hide-sm { display: none !important; }
            .ck-h1 { font-size: 26px !important; line-height: 32px !important; }
            .ck-btn a { display: block !important; }
        }
    </style>
</head>
<body style="margin:0; padding:0; background-color:#FBF6EE; color:#14213D; font-family:'Segoe UI', Roboto, Helvetica, Arial, sans-serif; -webkit-text-size-adjust:100%;">
    {{-- Dòng xem trước trong hộp thư --}}
    <div style="display:none; max-height:0; overflow:hidden; mso-hide:all; font-size:1px; line-height:1px; color:#FBF6EE; opacity:0;">
        @yield('preheader')&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#FBF6EE; background-image:radial-gradient(rgba(20,33,61,0.06) 1px, transparent 1px); background-size:18px 18px;">
        <tr>
            <td align="center" style="padding:28px 12px 40px;">
                <table role="presentation" class="ck-container" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px; max-width:600px;">

                    {{-- Logo --}}
                    <tr>
                        <td class="ck-pad" style="padding:0 8px 18px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td valign="middle">
                                        <a href="{{ url('/') }}" style="text-decoration:none; color:#14213D;">
                                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                                <tr>
                                                    <td valign="middle" style="width:38px; height:38px; background-color:#F43F5E; border-radius:19px; text-align:center; color:#ffffff; font-size:18px; line-height:38px;">&#x1F4CD;</td>
                                                    <td valign="middle" style="padding-left:10px;">
                                                        <span style="display:block; font-size:9px; letter-spacing:2px; text-transform:uppercase; color:#6B7280; font-weight:700;">Du lịch</span>
                                                        <span class="ck-display" style="font-size:22px; font-weight:600; color:#14213D;">CheckIn</span>
                                                        <span style="display:inline-block; background-color:#F43F5E; color:#ffffff; font-size:14px; font-weight:800; padding:2px 7px; border-radius:6px; margin-left:3px;">Nào!</span>
                                                    </td>
                                                </tr>
                                            </table>
                                        </a>
                                    </td>
                                    <td valign="middle" align="right" class="ck-hide-sm" style="font-size:10px; letter-spacing:2px; text-transform:uppercase; color:#6B7280; font-weight:700;">
                                        @yield('eyebrow')
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Thẻ nội dung --}}
                    <tr>
                        <td>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:separate; background-color:#ffffff; border:1px solid #E6D5BA; border-radius:22px; box-shadow:0 18px 36px -26px rgba(20,33,61,0.45);">
                                <tr>
                                    <td style="border-radius:22px; overflow:hidden;">
                                        @yield('content')
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Chân thư --}}
                    <tr>
                        <td class="ck-pad" align="center" style="padding:26px 24px 0; font-size:12px; line-height:19px; color:#6B7280;">
                            <p class="ck-hand" style="margin:0 0 6px; font-size:22px; color:#E11D48;">Đi đâu cũng phải check-in!</p>
                            @hasSection('footer_note')
                                <p style="margin:0 0 10px;">@yield('footer_note')</p>
                            @endif
                            <p style="margin:0 0 10px;">
                                <a href="{{ url('/') }}" style="color:#14213D; font-weight:600; text-decoration:none;">Trang chủ</a>
                                &nbsp;·&nbsp;
                                <a href="{{ route('site.terms') }}" style="color:#14213D; font-weight:600; text-decoration:none;">Điều khoản</a>
                                &nbsp;·&nbsp;
                                <a href="{{ route('site.privacy') }}" style="color:#14213D; font-weight:600; text-decoration:none;">Bảo mật</a>
                                &nbsp;·&nbsp;
                                <a href="mailto:vietnamcong.it@gmail.com" style="color:#14213D; font-weight:600; text-decoration:none;">Hỗ trợ</a>
                            </p>
                            <p style="margin:0; color:#9CA3AF;">&copy; {{ date('Y') }} CheckIn Nào · Cộng đồng xê dịch & đặt chỗ nghỉ tại Việt Nam</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
