<?php

namespace App\Http\Controllers;

use App\Models\Hotel;
use App\Models\RoomType;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class HotelController extends Controller
{
    public function dashboard()
    {
        // Lấy thông tin khách sạn đầu tiên của người dùng đang đăng nhập
        $hotel = Hotel::where('owner_id', Auth::id())->first();

        // Nếu không tìm thấy (đề phòng lỗi hệ thống), có thể tạo mới hoặc báo lỗi
        if (!$hotel) {
            return redirect()->route('user.dashboard')->with('error', 'Không tìm thấy thông tin khách sạn.');
        }

        return view('hotel.dashboard', compact('hotel'));
    }

    public function info()
    {
        // Lấy thông tin khách sạn đầu tiên của người dùng đang đăng nhập
        $hotel = Hotel::where('owner_id', Auth::id())->first();

        // Nếu không tìm thấy (đề phòng lỗi hệ thống), có thể tạo mới hoặc báo lỗi
        if (!$hotel) {
            return redirect()->route('user.dashboard')->with('error', 'Không tìm thấy thông tin khách sạn.');
        }

        return view('hotel.info', compact('hotel'));
    }

    public function update(Request $request, $id)
    {
        // 1. Tìm khách sạn và kiểm tra quyền sở hữu
        $hotel = Hotel::where('owner_id', Auth::id())->findOrFail($id);

        // 2. Validate dữ liệu
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'star_rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            // Bạn có thể thêm validate cho checkin/checkout nếu đã thêm cột vào DB
        ]);

        // 3. Xử lý logic bổ sung (ví dụ: cập nhật slug nếu đổi tên)
        if ($hotel->name !== $request->name) {
            $validated['slug'] = Str::slug($request->name) . '-' . Str::random(5);
        }

        // 4. Cập nhật vào Database
        $hotel->update($validated);

        // 5. Quay lại trang kèm thông báo thành công
        return redirect()->back()->with('success', 'Thông tin khách sạn đã được cập nhật thành công!');
    }

    public function detail($slug)
    {
        // Tìm khách sạn theo slug
        $hotel = Hotel::where('slug', $slug)->firstOrFail();

        // Trả về view chi tiết khách sạn
        return view('hotel.detail', compact('hotel'));
    }

    public function booking($roomTypeId)
    {
        // Lấy thông tin loại phòng kèm theo khách sạn của nó
        $roomType = RoomType::with(['hotel.images', 'images'])
            ->findOrFail($roomTypeId);
        $hotel = $roomType->hotel;

        return view('hotel.booking', compact(
            'hotel',
            'roomType',
        ));
    }

    public function bookingSuccess($id)
    {
        // 1. Lấy thông tin từ bảng Booking (chứa mọi chi tiết về đơn đặt phòng)
        // 2. Load kèm các quan hệ: hotel (để lấy tên hotel), roomType (để lấy tên loại phòng và ảnh)
        $booking = Booking::with([
            'hotel.images',
            'roomType.images'
        ])->findOrFail($id);

        // 3. Trả về view với biến $booking đã đầy đủ thông tin
        return view('hotel.booking-success', compact('booking'));
    }

    public function bookingManager() {
        return view('hotel.booking-manager');
    }
}
