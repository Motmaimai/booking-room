<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Hotel; // Đừng quên import Model Hotel
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        // 1. Validation cơ bản + các trường bổ sung từ Form
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => ['required', 'in:room_owner,hotel_owner'], // Chỉ cho phép 2 role này đăng ký công khai

            // Validate có điều kiện cho Hotel
            'hotel_name' => ['required_if:role,hotel_owner', 'nullable', 'string', 'max:255'],
            'hotel_phone' => ['required_if:role,hotel_owner', 'nullable', 'string', 'max:20'],
            'city' => ['required_if:role,hotel_owner', 'nullable', 'string', 'max:100'],
            'address' => ['required_if:role,hotel_owner', 'nullable', 'string', 'max:255'],
        ]);

        // 2. Sử dụng DB Transaction để đảm bảo an toàn dữ liệu
        try {
            $user = DB::transaction(function () use ($request) {

                // Tạo User
                $user = User::create([
                    'name' => $request->name,
                    'email' => $request->email,
                    'password' => Hash::make($request->password),
                    'status' => 'active',
                ]);

                // Gán Role (Sử dụng Spatie)
                $user->assignRole($request->role);

                // Nếu là Hotel Owner, tạo bản ghi khách sạn
                if ($request->role === User::ROLE_HOTEL_OWNER) {
                    Hotel::create([
                        'owner_id' => $user->id,
                        'name'     => $request->hotel_name,
                        'slug'     => Str::slug($request->hotel_name) . '-' . Str::random(5), // Tránh trùng slug
                        'phone'    => $request->hotel_phone,
                        'city'     => $request->city,
                        'address'  => $request->address,
                        'is_active'=> true,
                    ]);
                }

                return $user;
            });

            event(new Registered($user));
            Auth::login($user);

            // Redirect dựa trên role (Tùy chọn)
            if ($user->hasRole('hotel_owner')) {
                return redirect()->route('dashboard')->with('success', 'Chào mừng đối tác khách sạn!');
            }

            return redirect(route('dashboard', absolute: false));

        } catch (\Exception $e) {
            dd($e);
            // Nếu có lỗi, quay lại form kèm thông báo
            return back()->withInput()->withErrors(['error' => 'Đã có lỗi xảy ra trong quá trình đăng ký. Vui lòng thử lại.']);
        }
    }
}
