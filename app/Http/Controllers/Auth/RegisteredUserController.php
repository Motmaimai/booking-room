<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterUserRequest;
use App\Services\User\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterUserRequest $request, RegistrationService $registration): RedirectResponse
    {
        try {
            $user = $registration->register($request->validated());
        } catch (\Throwable $e) {
            // Không dùng report($e): thông điệp lỗi SQL có thể chứa dữ liệu đăng ký (mật khẩu đã băm)
            Log::error('Đăng ký tài khoản thất bại', ['exception' => $e::class, 'code' => $e->getCode(), 'at' => $e->getFile().':'.$e->getLine()]);

            return back()->withInput()->withErrors(['error' => 'Đã có lỗi xảy ra trong quá trình đăng ký. Vui lòng thử lại.']);
        }

        Auth::login($user);

        return redirect()->route('verification.notice')
            ->with('success', 'Đăng ký thành công! Vui lòng kiểm tra email để xác thực tài khoản trước khi tiếp tục.');
    }
}
