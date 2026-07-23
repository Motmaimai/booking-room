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
            'role' => ['required', 'in:room_owner,hotel_owner,user'],
            'hotel_name' => ['required_if:role,hotel_owner', 'nullable', 'string', 'max:255'],
            'hotel_phone' => ['required_if:role,hotel_owner', 'nullable', 'string', 'max:20'],
            'city' => ['required_if:role,hotel_owner', 'nullable', 'string', 'max:100'],
            'address' => ['required_if:role,hotel_owner', 'nullable', 'string', 'max:255'],
        ], [
            // Name
            'name.required' => 'Vui lòng nhập họ tên.',
            'name.string' => 'Họ tên phải là chuỗi ký tự.',
            'name.max' => 'Họ tên không được vượt quá 255 ký tự.',

            // Email
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.string' => 'Email phải là chuỗi ký tự.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
            'email.max' => 'Email không được vượt quá 255 ký tự.',
            'email.unique' => 'Địa chỉ email này đã được sử dụng.',

            // Password
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',

            // Role
            'role.required' => 'Vui lòng chọn vai trò tài khoản.',
            'role.in' => 'Vai trò không hợp lệ.',

            // Hotel Owner Conditional Fields
            'hotel_name.required_if' => 'Vui lòng nhập tên khách sạn.',
            'hotel_name.max' => 'Tên khách sạn không được vượt quá 255 ký tự.',

            'hotel_phone.required_if' => 'Vui lòng nhập số điện thoại khách sạn.',
            'hotel_phone.max' => 'Số điện thoại không được vượt quá 20 ký tự.',

            'city.required_if' => 'Vui lòng chọn hoặc nhập thành phố.',
            'city.max' => 'Tên thành phố không được vượt quá 100 ký tự.',

            'address.required_if' => 'Vui lòng nhập địa chỉ khách sạn.',
            'address.max' => 'Địa chỉ không được vượt quá 255 ký tự.',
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
                        'slug'     => Str::slug($request->hotel_name) . '-' . Str::random(5),
                        'phone'    => $request->hotel_phone,
                        'city'     => $request->city,
                        'address'  => $request->address,
                        'is_active'=> false,
                    ]);
                }

                return $user;
            });

            event(new Registered($user));
            Auth::login($user);

            return redirect()->route('verification.notice')
                ->with('success', 'Đăng ký thành công! Vui lòng kiểm tra email để xác thực tài khoản trước khi tiếp tục.');

        } catch (\Exception $e) {
            // Nếu có lỗi, quay lại form kèm thông báo
            return back()->withInput()->withErrors(['error' => 'Đã có lỗi xảy ra trong quá trình đăng ký. Vui lòng thử lại.']);
        }
    }
}
