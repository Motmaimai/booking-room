<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use Jenssegers\Agent\Agent;

class UpdateUserDeviceInfoOnLogin
{
    public function handle(Login $event): void
    {
        $user = $event->user;
        $agent = new Agent();

        $deviceType = 'Desktop';
        if ($agent->isPhone()) $deviceType = 'Phone';
        elseif ($agent->isTablet()) $deviceType = 'Tablet';
        elseif ($agent->isRobot()) $deviceType = 'Robot/Crawler';

        // Chỉ update đúng 1 lần duy nhất lúc vừa đăng nhập thành công
        $user->update([
            'ip_address'       => request()->ip(),
            'device_type'      => $deviceType,
            'browser_name'     => $agent->browser(),
            'browser_version'  => $agent->version($agent->browser()),
            'platform_name'    => $agent->platform(),
            'platform_version' => $agent->version($agent->platform()),
            'device_model'     => $agent->device() ?: null,
        ]);
    }
}
