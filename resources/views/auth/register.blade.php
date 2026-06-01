<x-guest-layout>
    <div class="mb-8 text-center">
        <h2 class="text-2xl font-bold text-gray-900">Tạo tài khoản mới</h2>
        <p class="text-gray-500">Chọn loại hình kinh doanh phù hợp với bạn</p>
    </div>

    <form method="POST" action="{{ route('register') }}" x-data="{ role: 'user' }">
        @csrf

        <div class="grid grid-cols-2 gap-4 mb-6">

            <div class="relative border-2 rounded-xl p-4 cursor-pointer transition-all mb-0 select-none block"
                @click="role = 'user'"
                :class="role === 'user' ? 'border-rose-500 bg-rose-50' : 'border-gray-200 hover:border-gray-300'">

                <input type="radio" name="role" value="user" class="hidden" x-model="role">

                <div class="flex flex-col items-center text-center">
                    <i class="fa-solid fa-user text-xl mb-2" :class="role === 'user' ? 'text-rose-500' : 'text-gray-400'"></i>
                    <span class="block font-bold text-sm">Cá nhân</span>
                    <span class="text-[10px] text-gray-500">Người dùng cá nhân</span>
                </div>

                <div x-show="role === 'user'" class="absolute top-2 right-2 text-rose-500" x-cloak>
                    <i class="fa-solid fa-circle-check text-sm"></i>
                </div>
            </div>

            <div class="relative border-2 rounded-xl p-4 cursor-pointer transition-all mb-0 select-none block"
                @click="role = 'hotel_owner'"
                :class="role === 'hotel_owner' ? 'border-rose-500 bg-rose-50' : 'border-gray-200 hover:border-gray-300'">

                <input type="radio" name="role" value="hotel_owner" class="hidden" x-model="role">

                <div class="flex flex-col items-center text-center">
                    <i class="fa-solid fa-hotel text-xl mb-2" :class="role === 'hotel_owner' ? 'text-rose-500' : 'text-gray-400'"></i>
                    <span class="block font-bold text-sm">Doanh nghiệp</span>
                    <span class="text-[10px] text-gray-500">Chủ khách sạn/Homestay</span>
                </div>

                <div x-show="role === 'hotel_owner'" class="absolute top-2 right-2 text-rose-500" x-cloak>
                    <i class="fa-solid fa-circle-check text-sm"></i>
                </div>
            </div>

        </div>

        <div class="space-y-4">
            <div>
                <label for="name" class="block font-medium text-sm text-gray-700" x-text="role === 'hotel_owner' ? 'Họ và tên chủ sở hữu' : 'Họ và tên'"></label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus placeholder="Nguyễn Văn A"
                    class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                @error('name')
                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block font-medium text-sm text-gray-700">Email đăng nhập</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required
                    class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                @error('email')
                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div x-show="role === 'hotel_owner'" x-transition class="mt-6 p-4 bg-blue-50 rounded-xl border border-blue-100 space-y-4">
            <h3 class="font-bold text-blue-800 text-sm uppercase tracking-wider">Thông tin Khách sạn</h3>

            <div>
                <label for="hotel_name" class="block font-medium text-sm text-gray-700">Tên khách sạn</label>
                <input id="hotel_name" type="text" name="hotel_name" value="{{ old('hotel_name') }}" placeholder="Ví dụ: Diamond Hotel & Spa"
                    :required="role === 'hotel_owner'"
                    class="block mt-1 w-full border-blue-200 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                @error('hotel_name')
                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="hotel_phone" class="block font-medium text-sm text-gray-700">Số điện thoại khách sạn</label>
                    <input id="hotel_phone" type="text" name="hotel_phone" value="{{ old('hotel_phone') }}"
                        :required="role === 'hotel_owner'"
                        class="block mt-1 w-full border-blue-200 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                    @error('hotel_phone')
                        <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="city" class="block font-medium text-sm text-gray-700">Thành phố</label>
                    <input id="city" type="text" name="city" value="{{ old('city') }}" placeholder="Hà Nội..."
                        :required="role === 'hotel_owner'"
                        class="block mt-1 w-full border-blue-200 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                    @error('city')
                        <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="address" class="block font-medium text-sm text-gray-700">Địa chỉ cụ thể</label>
                <input id="address" type="text" name="address" value="{{ old('address') }}" placeholder="Số 123, đường..."
                    :required="role === 'hotel_owner'"
                    autocomplete="off"
                    class="block mt-1 w-full border-blue-200 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                @error('address')
                    <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="mt-4 grid grid-cols-2 gap-4">
            <div>
                <label for="password" class="block font-medium text-sm text-gray-700">Mật khẩu</label>
                <input id="password" type="password" name="password" required autocomplete="new-password"
                    class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
            </div>
            <div>
                <label for="password_confirmation" class="block font-medium text-sm text-gray-700">Xác nhận mật khẩu</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                    class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
            </div>
            @error('password')
                <p class="text-sm text-red-600 col-span-2 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-col gap-4 items-center justify-center mt-8">
            <button type="submit"
                    class="w-full flex justify-center bg-rose-500 hover:bg-rose-600 text-white font-bold py-3 text-lg rounded-md transition-colors shadow-sm uppercase tracking-wider"
                    x-text="role === 'hotel_owner' ? 'Đăng ký đối tác' : 'Đăng ký tài khoản'">
                Đăng ký tài khoản
            </button>

            <a class="underline text-sm text-gray-600 hover:text-gray-900" href="{{ route('login') }}">
                Bạn đã có tài khoản?
            </a>
        </div>
    </form>
</x-guest-layout>
