<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #f1f1f1; border-radius: 10px;">
        <h2 style="color: #e11d48;">Cảm ơn bạn đã đặt phòng tại CheckinNao! 🎉</h2>
        <p>Chào <strong>{{ $booking->customer_name }}</strong>,</p>
        <p>Yêu cầu đặt phòng của bạn đã được tiếp nhận thành công. Dưới đây là thông tin chi tiết mã booking của bạn:</p>

        <table style="width: 100%; border-collapse: collapse; margin: 20px 0;">
            <tr style="background-color: #ffe4e6;">
                <th style="padding: 10px; text-align: left; border: 1px solid #ffe4e6;">Mã Đặt Phòng</th>
                <td style="padding: 10px; border: 1px solid #ffe4e6;"><strong>{{ $booking->booking_code }}</strong></td>
            </tr>
            <tr>
                <th style="padding: 10px; text-align: left; border: 1px solid #ddd;">Khách sạn</th>
                <td style="padding: 10px; border: 1px solid #ddd;">{{ $booking->hotel->name }}</td>
            </tr>
            <tr>
                <th style="padding: 10px; text-align: left; border: 1px solid #ddd;">Hạng phòng</th>
                <td style="padding: 10px; border: 1px solid #ddd;">{{ $booking->roomType->name }}</td>
            </tr>
            <tr>
                <th style="padding: 10px; text-align: left; border: 1px solid #ddd;">Ngày Check-in</th>
                <td style="padding: 10px; border: 1px solid #ddd;">{{ $booking->check_in_date }}</td>
            </tr>
            <tr>
                <th style="padding: 10px; text-align: left; border: 1px solid #ddd;">Ngày Check-out</th>
                <td style="padding: 10px; border: 1px solid #ddd;">{{ $booking->check_out_date }}</td>
            </tr>
            <tr style="font-weight: bold; color: #e11d48;">
                <th style="padding: 10px; text-align: left; border: 1px solid #ddd;">Tổng thanh toán</th>
                <td style="padding: 10px; border: 1px solid #ddd;">₫{{ number_format($booking->total_price, 0, ',', '.') }}</td>
            </tr>
        </table>

        <p>Khách sạn sẽ liên hệ lại với bạn trong thời gian sớm nhất để xác nhận trạng thái phòng.</p>
        <p>Chúc bạn có một chuyến đi trải nghiệm check-in thật tuyệt vời! 🗺️</p>
        <hr style="border: 0; border-top: 1px solid #eee; margin: 20px 0;">
        <p style="font-size: 11px; color: #999; text-align: center;">Hệ thống nền tảng du lịch CheckinNao</p>
    </div>
</body>
</html>
