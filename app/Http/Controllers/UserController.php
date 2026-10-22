<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateOneSignalIdRequest;
use App\Models\User;
use App\Services\User\ProfileService;

class UserController extends Controller
{
    public function dashboard()
    {
        return view('user.dashboard');
    }

    public function placesCreate()
    {
        return view('user.places-create');
    }

    public function myBookings()
    {
        return view('user.my-bookings');
    }

    public function profile($id)
    {
        $user = User::findOrFail($id);

        return view('user.profile', compact('user'));
    }

    public function itineraryCreate()
    {
        return view('user.itinerary-create');
    }

    public function notifications()
    {
        return view('user.notifications');
    }

    public function updateOneSignalId(UpdateOneSignalIdRequest $request, ProfileService $profiles)
    {
        $user = $request->user();

        if ($user) {
            $profiles->setPushSubscription($user, $request->validated('onesignal_id'));

            return response()->json([
                'success' => true,
                'message' => 'Cập nhật OneSignal ID thành công!',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Người dùng chưa đăng nhập.',
        ], 401);
    }
}
