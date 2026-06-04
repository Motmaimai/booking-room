<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e2e8f0; border-radius: 10px;">
        <h2 style="color: #2563eb;">🔔 Có đơn đặt phòng mới từ CheckinNao!</h2>
        <p>Ban quản lý khách sạn <strong>{{ $booking->hotel->name }}</strong> thân mến,</p>
        <p>Hệ thống CheckinNao vừa ghi nhận một đơn đặt phòng mới cho cơ sở của bạn với thông tin như sau:</p>

        <ul style="background: #f8fafc; padding: 20px; list-style-type: none; border-radius: 8px;">
            <li><strong>Mã đơn hàng:</strong> {{ $booking->booking_code }}</li>
            <li><strong>Tên khách hàng:</strong> {{ $booking->customer_name }}</li>
            <li><strong>Số điện thoại:</strong> {{ $booking->customer_phone }}</li>
            <li><strong>Email khách:</strong> {{ $booking->customer_email }}</li>
            <li><strong>Hạng phòng chọn:</strong> {{ $booking->roomType->name }}</li>
            <li><strong>Thời gian lưu trú:</strong> {{ $booking->check_in_date }} đến {{ $booking->check_out_date }}</li>
            <li><strong>Số lượng khách:</strong> {{ $booking->adults }} Người lớn, {{ $booking->children }} Trẻ em</li>
            <li><strong>Ghi chú từ khách:</strong> {{ $booking->note ?? 'Không có' }}</li>
        </ul>

        <p>Vui lòng truy cập ngay vào trang quản trị hệ thống để kiểm tra quỹ phòng và tiến hành cập nhật trạng thái xử lý đơn đặt phòng này cho khách hàng.</p>
        <hr style="border: 0; border-top: 1px solid #eee; margin: 20px 0;">
        <p style="font-size: 11px; color: #999; text-align: center;">Đội ngũ vận hành đối tác CheckinNao</p>
    </div>
</body>
</html>
