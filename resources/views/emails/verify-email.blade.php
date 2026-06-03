<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Xác thực tài khoản CheckinNao</title>
</head>
<body style="font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f6f9; margin: 0; padding: 40px 0;">
    <table align="center" border="0" cellpadding="0" cellspacing="0" width="600" style="background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
        <!-- Header -->
        <tr>
            <td bgcolor="#f43f5e" style="padding: 30px; text-align: center; color: #ffffff;">
                <h1 style="margin: 0; font-size: 24px; font-weight: bold; letter-spacing: 1px;">CheckinNao</h1>
                <p style="margin: 5px 0 0 0; opacity: 0.9; font-size: 14px;">Mạng xã hội & Đặt phòng du lịch</p>
            </td>
        </tr>
        <!-- Body -->
        <tr>
            <td style="padding: 40px 30px;">
                <p style="font-size: 16px; color: #333333; margin-top: 0;">Chào anh/chị <strong>{{ $user->name }}</strong>,</p>
                <p style="font-size: 15px; color: #555555; line-height: 1.6;">
                    Cảm ơn anh/chị đã đăng ký tài khoản tại CheckinNao. Để kích hoạt thông tin tài khoản và bắt đầu vận hành trên hệ thống, anh/chị vui lòng xác thực địa chỉ email bằng cách nhấn vào nút bên dưới:
                </p>

                <!-- Nút bấm -->
                <table align="center" border="0" cellpadding="0" cellspacing="0" style="margin: 30px auto;">
                    <tr>
                        <td align="center" bgcolor="#f43f5e" style="border-radius: 6px;">
                            <a href="{{ $url }}" target="_blank" style="display: inline-block; padding: 14px 30px; color: #ffffff; text-decoration: none; font-size: 15px; font-weight: bold;">
                                Xác Thực Email Ngay
                            </a>
                        </td>
                    </tr>
                </table>

                <p style="font-size: 13px; color: #999999; line-height: 1.5; margin-bottom: 0;">
                    * Đường dẫn xác thực này sẽ hết hạn sau 60 phút. Nếu anh/chị không thực hiện yêu cầu này, vui lòng bỏ qua email này.
                </p>
            </td>
        </tr>
        <!-- Footer -->
        <tr>
            <td bgcolor="#fafafa" style="padding: 20px 30px; border-top: 1px solid #eeeeee; text-align: center; font-size: 12px; color: #999999;">
                &copy; {{ date('Y') }} CheckinNao. All rights reserved.
            </td>
        </tr>
    </table>
</body>
</html>
