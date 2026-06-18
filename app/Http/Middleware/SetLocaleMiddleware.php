<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class SetLocaleMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // 2. Định hình locale sẽ áp dụng cho Request này
        if (Auth::check() && Auth::user()->locale) {
            // Nếu user đã đăng nhập và có cài đặt ngôn ngữ trong DB -> Lấy từ DB
            $locale = Auth::user()->locale;
            // Đồng bộ lại vào session để các tầng logic khác (nếu có) dùng chung
            session(['locale' => $locale]);
        } else {
            // Nếu chưa đăng nhập -> Lấy từ session (hoặc fallback về config mặc định của hệ thống)
            $locale = session('locale', config('app.locale'));
        }

        // 3. Set locale cho toàn bộ ứng dụng
        App::setLocale($locale);

        return $next($request); // ĐÚNG: Phải là $next($request)
    }
}
