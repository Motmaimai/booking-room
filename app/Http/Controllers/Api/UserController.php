<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function updateOneSignalId(Request $request)
    {
        $request->validate([
            'onesignal_id' => 'required|string',
        ]);

        /** @var \App\Models\User $user */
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
