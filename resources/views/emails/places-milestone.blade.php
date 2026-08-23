<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #fce7f3; border-radius: 10px;">
        <h2 style="color: #f43f5e;">🎉 Chúc mừng phượt thủ {{ $user->name }}!</h2>

        <p>Chào bạn,</p>

        <p>Những địa điểm và kinh nghiệm bạn chia sẻ trên <strong>CheckinNao</strong> đang được cộng đồng đón nhận cực kỳ nồng nhiệt!</p>

        <div style="text-align: center; background-color: #fff5f5; padding: 24px; border-radius: 12px; border: 1px solid #fce7f3; margin: 25px 0;">
            <p style="margin: 0; color: #64748b; font-size: 14px;">Tổng lượt xem các địa điểm của bạn</p>
            <h1 style="color: #f43f5e; font-size: 48px; margin: 10px 0;">{{ number_format($totalViews) }}</h1>
            <p style="margin: 0; color: #0f172a; font-weight: bold;">👀 Lượt xem</p>
        </div>

        <p>Đây là một cột mốc rất ấn tượng! Những thông tin hữu ích của bạn đã giúp ích cho rất nhiều anh em trong cộng đồng có những chuyến đi trọn vẹn hơn.</p>

        <p>Cảm ơn bạn đã đồng hành cùng CheckinNao. Hãy tiếp tục chia sẻ những tọa độ mới để cùng nhau lan tỏa đam mê xê dịch nhé!</p>

        <div style="text-align: center; margin: 30px 0;">
            <a href="{{ route('user.profile') }}" style="background-color: #f43f5e; color: #ffffff; padding: 12px 25px; text-decoration: none; font-weight: bold; border-radius: 5px; display: inline-block; box-shadow: 0 4px 6px -1px rgba(244, 63, 94, 0.2);">
                Xem danh sách địa điểm của bạn
            </a>
        </div>

        <p>Thân ái,</p>
        <p style="margin-top: 0; font-weight: bold;">Đội ngũ phát triển CheckinNao</p>

        <hr style="border: 0; border-top: 1px solid #fbcfe8; margin: 20px 0;">
        <p style="font-size: 11px; color: #9aa5b1; text-align: center;">Bạn nhận được email này vì đã đạt cột mốc đóng góp mới trên hệ thống.</p>
    </div>
</body>
</html>
