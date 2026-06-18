<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #fce7f3; border-radius: 10px;">
        <!-- Đổi tiêu đề sang màu Rose rực rỡ -->
        <h2 style="color: #f43f5e;">🏕️ Anh em phượt thủ CheckinNao đang chờ bạn!</h2>
        <p>Chào phượt thủ <strong>{{ $user->name }}</strong> thân mến,</p>

        <p>Đã tròn một tuần trôi qua kể từ lần cuối bạn ghé thăm <strong>CheckinNao</strong>. Cộng đồng đang rất nhớ những bài chia sẻ kinh nghiệm, hình ảnh check-in và những cung đường tuyệt vời từ bạn!</p>

        <!-- Khung nội dung đổi border nhẹ sang tông hồng nhạt #fce7f3 cho dịu mắt -->
        <div style="background: #fff5f5; padding: 20px; border: 1px solid #fce7f3; border-radius: 8px; margin: 20px 0;">
            <p style="margin-top: 0; font-weight: bold; color: #f43f5e;">🔥 Có gì mới tại CheckinNao tuần qua?</p>
            <ul style="padding-left: 20px; margin-bottom: 0;">
                <li>Hàng loạt địa điểm check-in hoang sơ mới vừa được các đồng phượt khám phá.</li>
                <li>Hệ thống vừa cập nhật thêm nhiều tính năng theo dõi lịch trình cực tiện lợi.</li>
                <li>Cộng đồng thảo luận sôi nổi về các tọa độ săn mây và cắm trại hot nhất mùa này.</li>
            </ul>
        </div>

        <p>Đừng để đôi chân "cuồng đi" phải chờ đợi lâu, hãy quay lại hệ thống để cập nhật thông tin và lên kế hoạch cho những chuyến hành trình tiếp theo nhé!</p>

        <!-- Nút bấm CTA đổi sang màu Rose chủ đạo -->
        <div style="text-align: center; margin: 25px 0;">
            <a href="{{ route('home') }}" style="background-color: #f43f5e; color: #ffffff; padding: 12px 25px; text-decoration: none; font-weight: bold; border-radius: 5px; display: inline-block; box-shadow: 0 4px 6px -1px rgba(244, 63, 94, 0.2);">
                Quay lại CheckinNao ngay
            </a>
        </div>

        <p>Chúc bạn luôn tràn đầy năng lượng trên mọi vạn dặm hành trình!</p>

        <hr style="border: 0; border-top: 1px solid #fbcfe8; margin: 20px 0;">
        <p style="font-size: 11px; color: #9aa5b1; text-align: center;">Đội ngũ phát triển cộng đồng CheckinNao</p>
    </div>
</body>
</html>
