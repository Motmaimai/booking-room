<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\App;

class LanguageController extends Controller
{
    public function switchLang($locale)
    {
        // Danh sách ngôn ngữ được hệ thống CheckinNao hỗ trợ
        if (in_array($locale, ['vi', 'en'])) {
            Session::put('locale', $locale);
        }

        return redirect()->back();
    }
}
