<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;

class UserController extends Controller
{
    public function dashboard() {
        return view('user.dashboard');
    }

    public function placesCreate() {
        return view('user.places-create');
    }

    public function myBookings() {
        return view('user.my-bookings');
    }

    public function profile($id) {
        $user =  User::findOrFail($id);
        return view('user.profile', compact('user'));
    }

    public function itineraryCreate() {
        return view('user.itinerary-create');
    }

    public function notifications() {
        return view('user.notifications');
    }

    public function updateOneSignalId(Request $request)
    {
        $request->validate([
            'onesignal_id' => 'required|string',
        ]);

        $user = $request->user();

        if ($user) {
            $user->update([
                'onesignal_id' => $request->onesignal_id
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Cập nhật OneSignal ID thành công!'
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Người dùng chưa đăng nhập.'
        ], 401);
    }
}
