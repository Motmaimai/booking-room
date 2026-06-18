<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

class LanguageController extends Controller
{
    public function switchLang($locale)
    {
        if ($locale) {
            $lang = $locale;
            if (in_array($lang, ['en', 'vi'])) {
                session(['locale' => $lang]);

                // Nếu user đã đăng nhập thì cập nhật luôn vào DB để lần sau tự nhận
                if (Auth::check()) {
                    $user = Auth::user();
                    $user->update(['locale' => $lang]);
                }
            }
        }
        // Danh sách ngôn ngữ được hệ thống CheckinNao hỗ trợ
        if (in_array($locale, ['vi', 'en'])) {
            Session::put('locale', $locale);
        }

        return redirect()->back();
    }
}
