<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class SetLocaleMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->has('lang')) {
            $lang = $request->get('lang');
            if (in_array($lang, ['en', 'vi'])) {
                session(['locale' => $lang]);
            }
        }

        \App::setLocale(session('locale', config('app.locale')));

        return $next($request); // ĐÚNG: Phải là $next($request)
    }
}
