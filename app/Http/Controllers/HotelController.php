<?php

namespace App\Http\Controllers;

use App\Http\Requests\Hotel\UpdateHotelRequest;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\RoomType;
use App\Services\Hotel\HotelProfileService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class HotelController extends Controller
{
    public function dashboard()
    {
        // Lấy thông tin khách sạn đầu tiên của người dùng đang đăng nhập
        $hotel = Hotel::where('owner_id', Auth::id())->first();

        // Nếu không tìm thấy (đề phòng lỗi hệ thống), có thể tạo mới hoặc báo lỗi
        if (! $hotel) {
            return redirect()->route('user.dashboard')->with('error', 'Không tìm thấy thông tin khách sạn.');
        }

        return view('hotel.dashboard', compact('hotel'));
    }

    public function info()
    {
        // Lấy thông tin khách sạn đầu tiên của người dùng đang đăng nhập
        $hotel = Hotel::where('owner_id', Auth::id())->first();

        // Nếu không tìm thấy (đề phòng lỗi hệ thống), có thể tạo mới hoặc báo lỗi
        if (! $hotel) {
            return redirect()->route('user.dashboard')->with('error', 'Không tìm thấy thông tin khách sạn.');
        }

        return view('hotel.info', compact('hotel'));
    }

    public function update(UpdateHotelRequest $request, HotelProfileService $hotels, $id)
    {
        // Chỉ tìm trong các khách sạn của người đang đăng nhập (đảm bảo quyền sở hữu)
        $hotel = Hotel::where('owner_id', Auth::id())->findOrFail($id);

        $hotels->update($hotel, $request->validated());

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
        // Chỉ khách đặt (hoặc chủ khách sạn của đơn) mới xem được trang xác nhận
        // 1. Lấy thông tin từ bảng Booking (chứa mọi chi tiết về đơn đặt phòng)
        // 2. Load kèm các quan hệ: hotel (để lấy tên hotel), roomType (để lấy tên loại phòng và ảnh)
        $booking = Booking::with([
            'hotel.images',
            'roomType.images',
        ])->findOrFail($id);

        Gate::authorize('view', $booking);

        // 3. Trả về view với biến $booking đã đầy đủ thông tin
        return view('hotel.booking-success', compact('booking'));
    }

    public function bookingManager()
    {
        return view('hotel.booking-manager');
    }
}
