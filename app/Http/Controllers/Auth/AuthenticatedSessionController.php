<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        // $request->authenticate();
        // Lấy thông tin đăng nhập từ request (đã được validate qua LoginRequest)
        $credentials = $request->only('email', 'password');

        // Ép cứng tham số thứ hai là `true` để BẬT cơ chế "Remember Me" vĩnh viễn cho mọi lượt login
        if (! Auth::attempt($credentials, true)) {
            // Nếu sai tài khoản mật khẩu, ném ra lỗi của validation
            throw \Illuminate\Validation\ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        $request->session()->regenerate();

        // Lấy user vừa đăng nhập
        $user = auth()->user();

        // Kiểm tra Role
        if ($user->hasRole('hotel_owner')) {
            return redirect()
                ->route('hotel.dashboard')
                ->with('success', 'Chào mừng đối tác khách sạn!');
        }

        // Mặc định cho User hoặc các role khác
        return redirect()->intended(route('user.dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
