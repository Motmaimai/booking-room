<?php

namespace App\Http\Controllers;

use App\Services\User\ProfileService;
use Illuminate\Support\Facades\Auth;

class LanguageController extends Controller
{
    /** Danh sách ngôn ngữ được hệ thống CheckinNao hỗ trợ */
    private const SUPPORTED = ['vi', 'en'];

    public function switchLang(ProfileService $profiles, $locale)
    {
        if (in_array($locale, self::SUPPORTED, true)) {
            session(['locale' => $locale]);

            // Nếu user đã đăng nhập thì lưu luôn vào DB để lần sau tự nhận
            $profiles->setLocale(Auth::user(), $locale);
        }

        return redirect()->back();
    }
}
