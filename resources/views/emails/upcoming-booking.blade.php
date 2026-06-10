<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Thông báo đặt phòng</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #f0f0f0; border-radius: 10px;">

        @if($recipientType === 'customer')
            <h2>Xin chào {{ $booking->customer_name }},</h2>
            <p>Đây là thư nhắc nhở lịch đặt phòng của anh/chị tại <strong>{{ $booking->hotel->name }}</strong> sắp đến ngày nhận phòng!</p>
        @else
            <h2>Kính gửi Ban quản lý {{ $booking->hotel->name }},</h2>
            <p>Hệ thống xin thông báo có đơn đặt phòng sắp đến ngày Check-in. Vui lòng kiểm tra và chuẩn bị phòng chu đáo cho khách hàng.</p>
        @endif

        <div style="background-color: #f9f9f9; padding: 15px; border-radius: 8px; margin-top: 20px;">
            <h3 style="margin-top: 0; color: #e11d48;">THÔNG TIN ĐẶT PHÒNG (#{{ $booking->booking_code }})</h3>
            <p><strong>Khách hàng:</strong> {{ $booking->customer_name }}</p>
            <p><strong>Số điện thoại:</strong> {{ $booking->customer_phone }}</p>
            <p><strong>Loại phòng:</strong> {{ $booking->roomType->name }}</p>
            <p><strong>Số lượng:</strong> {{ $booking->rooms }} Phòng ({{ $booking->adults }} Người lớn)</p>
            <p><strong>Ngày Check-in:</strong> {{ \Carbon\Carbon::parse($booking->check_in_date)->format('d/m/Y') }}</p>
            <p><strong>Ngày Check-out:</strong> {{ \Carbon\Carbon::parse($booking->check_out_date)->format('d/m/Y') }}</p>
        </div>

        <p style="margin-top: 20px; font-size: 12px; color: #999;">
            *Đây là email tự động từ hệ thống quản lý phòng, vui lòng không trả lời thư này.
        </p>
    </div>
</body>
</html>
