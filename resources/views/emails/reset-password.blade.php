<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <title>Khôi phục mật khẩu CheckinNao</title>
    <style>
        /* Nhúng inline style bảo đảm hiển thị mượt trên tất cả bộ đọc mail (Gmail, Outlook...) */
        body { background-color: #070a13; font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; margin: 0; padding: 0; width: 100% !important; color: #cbd5e1; }
        .wrapper { background-color: #070a13; margin: 0; padding: 40px 16px; width: 100%; text-align: center; }
        .card { background-color: #111827; border: 1px solid rgba(244, 63, 94, 0.15); border-radius: 24px; margin: 0 auto; max-width: 520px; padding: 40px 32px; text-align: left; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.6); }
        .logo { font-size: 24px; font-weight: 900; color: #ffffff; text-decoration: none; text-align: center; display: block; margin-bottom: 32px; tracking-wider; }
        .logo span { background-color: #f43f5e; color: #ffffff; padding: 3px 10px; border-radius: 10px; font-size: 13px; margin-left: 6px; font-weight: 800; text-transform: uppercase; }
        h1 { color: #ffffff; font-size: 20px; font-weight: 800; margin-top: 0; margin-bottom: 16px; }
        p { color: #94a3b8; font-size: 14px; line-height: 1.6; margin-top: 0; margin-bottom: 20px; }
        .highlight { color: #f43f5e; font-weight: 600; }
        .btn-container { text-align: center; margin: 30px 0; }
        .button { background-color: #f43f5e; background-image: linear-gradient(to right, #f43f5e, #ec4899); border-radius: 14px; color: #ffffff !important; display: inline-block; font-size: 14px; font-weight: bold; padding: 14px 28px; text-decoration: none; text-align: center; box-shadow: 0 6px 20px rgba(244, 63, 94, 0.4); }
        .subtext { border-top: 1px solid rgba(255, 255, 255, 0.06); margin-top: 28px; padding-top: 24px; font-size: 12px; color: #64748b; line-height: 1.5; word-break: break-all; }
        .subtext a { color: #f43f5e; text-decoration: none; }
        .footer { text-align: center; margin-top: 32px; font-size: 12px; color: #475569; font-weight: 500; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="card">
            <a href="{{ config('app.url') }}" class="logo">
                Checkin<span>Nào</span>
            </a>

            <h1>Xin chào bạn đồng hành! 👋</h1>
            <p>Bạn nhận được email này vì hệ thống vừa nhận được một yêu cầu cấp lại chìa khóa bảo mật (đặt lại mật khẩu) cho tài khoản phượt thủ / chủ chỗ nghỉ của bạn trên hệ thống bản đồ số.</p>

            <div class="btn-container">
                <a href="{{ $url }}" class="button" target="_blank" rel="noopener">
                    Đặt Lại Mật Khẩu Ngay 🔑
                </a>
            </div>

            <p>Liên kết đặt lại mật mã hành trình này sẽ chính thức hết hạn sau <strong class="highlight">{{ config('auth.passwords.'.config('auth.defaults.passwords').'.expire') }} phút</strong> vì lý do an toàn thông tin.</p>
            <p>If you did not request a password reset, no further action is required. Mật mã cũ của bạn vẫn được giữ an toàn tuyệt đối trên radar hệ thống.</p>

            <p>Thân mến,<br><strong style="color: #ffffff;">Đội ngũ CheckinNao</strong></p>

            <div class="subtext">
                Nếu nút bấm phía trên không hoạt động, bro vui lòng sao chép và dán liên kết dưới đây thẳng vào thanh địa chỉ của trình duyệt web: <br>
                <a href="{{ $url }}">{{ $url }}</a>
            </div>
        </div>

        <div class="footer">
            &copy; {{ date('Y') }} CheckinNao. Mạng lưới bản đồ du lịch số hóa Việt Nam.
        </div>
    </div>
</body>
</html>
