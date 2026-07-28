<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f4f4f5; margin: 0; padding: 20px; }
        .email-card { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05); padding: 30px; }
        .header { text-align: center; margin-bottom: 24px; }
        .notification-item { display: flex; align-items: center; padding: 12px 0; border-bottom: 1px solid #f0f0f0; }
        .btn-action { display: block; width: 100%; text-align: center; background: #fe2c55; color: #ffffff; padding: 12px 0; border-radius: 6px; text-decoration: none; font-weight: bold; margin-top: 24px; }
    </style>
</head>
<body>
    <div class="email-card">
        <div class="header">
            <h3>Bạn có thông báo mới chưa xem!</h3>
            <p>Chào bạn, dưới đây là các hoạt động tương tác gần đây trên tài khoản của bạn mà bạn chưa xem:</p>
        </div>

        @foreach($notifications as $item)
            <div class="notification-item">
                <div>
                    <strong>{{ $item->title }}</strong>
                    <p style="margin: 4px 0 0 0; color: #666; font-size: 14px;">{{ $item->content }}</p>
                    <span style="font-size: 12px; color: #999;">{{ $item->created_at->diffForHumans() }}</span>
                </div>
            </div>
        @endforeach

        <a href="{{ route('user.notifications') }}" class="btn-action">Xem ngay trên hệ thống</a>
    </div>
</body>
</html>
