<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  ...$roles  Danh sách các role được phép truy cập (Tham số động)
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        // 1. Kiểm tra xem user đã đăng nhập chưa
        if (!auth()->check()) {
            abort(401, 'Vui lòng đăng nhập để tiếp tục.');
        }

        // 2. Duyệt qua danh sách các role được truyền vào qua tham số route
        foreach ($roles as $role) {
            // Kiểm tra xem user hiện tại có sở hữu một trong các role này không
            if (auth()->user()->hasRole($role)) {
                return $next($request);
            }
        }

        // 3. Nếu không có bất kỳ role nào khớp, chặn truy cập
        abort(403, 'Bạn không có quyền truy cập vào chức năng này.');
    }
}
