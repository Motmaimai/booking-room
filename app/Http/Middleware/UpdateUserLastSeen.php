<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Jenssegers\Agent\Agent;

class UpdateUserLastSeen
{
    public function handle(Request $request, Closure $next)
    {
        if (auth()->check()) {
            $user = auth()->user();
            $agent = new Agent();

            // 1. Xác định loại thiết bị bằng hàm của gói Agent
            $deviceType = 'Desktop';
            if ($agent->isPhone()) {
                $deviceType = 'Phone';
            } elseif ($agent->isTablet()) {
                $deviceType = 'Tablet';
            } elseif ($agent->isRobot()) {
                $deviceType = 'Robot/Crawler';
            }

            // 2. Gom tất cả thông tin lại để chuẩn bị update
            $user->update([
                'last_seen_at'     => now(),
                'ip_address'       => $request->ip(),
                'device_type'      => $deviceType,

                // Lấy tên trình duyệt (Chrome) và phiên bản (122.0)
                'browser_name'     => $agent->browser(),
                'browser_version'  => $agent->version($agent->browser()),

                // Lấy tên hệ điều hành (Windows, iOS) và phiên bản (11, 17.4)
                'platform_name'    => $agent->platform(),
                'platform_version' => $agent->version($agent->platform()),

                // Lấy tên dòng máy cụ thể (ví dụ: iPhone nếu dùng điện thoại, nếu máy tính sẽ là false/null)
                'device_model'     => $agent->device() ?: null,
            ]);
        }

        return $next($request);
    }
}
