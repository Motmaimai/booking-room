<x-guest-layout>
    <div class="mb-8 text-center">
        <h2 class="text-2xl font-bold text-gray-900">Tạo tài khoản mới</h2>
        <p class="text-gray-500">Chọn loại hình kinh doanh phù hợp với bạn</p>
    </div>

    <form method="POST" action="{{ route('register') }}" x-data="{ role: 'room_owner' }">
        @csrf

        <div class="grid grid-cols-2 gap-4 mb-6">
            <label class="relative border-2 rounded-xl p-4 cursor-pointer transition-all"
                :class="role === 'room_owner' ? 'border-rose-500 bg-rose-50' : 'border-gray-200 hover:border-gray-300'">
                <input type="radio" name="role" value="room_owner" class="hidden" x-model="role">
                <div class="flex flex-col items-center text-center">
                    <i class="fa-solid fa-user text-xl mb-2" :class="role === 'room_owner' ? 'text-rose-500' : 'text-gray-400'"></i>
                    <span class="block font-bold text-sm">Cá nhân</span>
                    <span class="text-[10px] text-gray-500">Phòng đơn, Homestay nhỏ</span>
                </div>
                <template x-if="role === 'room_owner'">
                    <div class="absolute top-2 right-2 text-rose-500">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                </template>
            </label>

            <label class="relative border-2 rounded-xl p-4 cursor-pointer transition-all"
                :class="role === 'hotel_owner' ? 'border-rose-500 bg-rose-50' : 'border-gray-200 hover:border-gray-300'">
                <input type="radio" name="role" value="hotel_owner" class="hidden" x-model="role">
                <div class="flex flex-col items-center text-center">
                    <i class="fa-solid fa-hotel text-xl mb-2" :class="role === 'hotel_owner' ? 'text-rose-500' : 'text-gray-400'"></i>
                    <span class="block font-bold text-sm">Doanh nghiệp</span>
                    <span class="text-[10px] text-gray-500">Khách sạn, Nhà nghỉ</span>
                </div>
                <template x-if="role === 'hotel_owner'">
                    <div class="absolute top-2 right-2 text-rose-500">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                </template>
            </label>
        </div>

        <div class="space-y-4">
            <div>
                <x-input-label for="name" :value="__('Họ và tên chủ sở hữu')" />
                <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus placeholder="Nguyễn Văn A" />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="email" :value="__('Email đăng nhập')" />
                <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>
        </div>

        <div x-show="role === 'hotel_owner'" x-transition class="mt-6 p-4 bg-blue-50 rounded-xl border border-blue-100 space-y-4">
            <h3 class="font-bold text-blue-800 text-sm uppercase tracking-wider">Thông tin Khách sạn</h3>

            <div>
                <x-input-label for="hotel_name" :value="__('Tên khách sạn')" />
                <x-text-input id="hotel_name" class="block mt-1 w-full border-blue-200" type="text" name="hotel_name" :value="old('hotel_name')" placeholder="Ví dụ: Diamond Hotel & Spa" />
                <x-input-error :messages="$errors->get('hotel_name')" class="mt-2" />
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <x-input-label for="hotel_phone" :value="__('Số điện thoại khách sạn')" />
                    <x-text-input id="hotel_phone" class="block mt-1 w-full border-blue-200" type="text" name="hotel_phone" :value="old('hotel_phone')" />
                </div>
                <div>
                    <x-input-label for="city" :value="__('Thành phố')" />
                    <x-text-input id="city" class="block mt-1 w-full border-blue-200" type="text" name="city" :value="old('city')" placeholder="Hà Nội..." />
                </div>
            </div>

            <div>
                <x-input-label for="address" :value="__('Địa chỉ cụ thể')" />
                <x-text-input id="address" class="block mt-1 w-full border-blue-200" type="text" name="address" :value="old('address')" placeholder="Số 123, đường..." />
            </div>
        </div>

        <div class="mt-4 grid grid-cols-2 gap-4">
            <div>
                <x-input-label for="password" :value="__('Mật khẩu')" />
                <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required autocomplete="new-password" />
            </div>
            <div>
                <x-input-label for="password_confirmation" :value="__('Xác nhận mật khẩu')" />
                <x-text-input id="password_confirmation" class="block mt-1 w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
            </div>
            <x-input-error :messages="$errors->get('password')" class="col-span-2 mt-1" />
        </div>

        <div class="flex flex-col gap-4 items-center justify-center mt-8">
            <x-primary-button class="w-full justify-center !bg-rose-500 hover:!bg-rose-600 py-3 text-lg font-bold">
                {{ __('Đăng ký đối tác') }}
            </x-primary-button>

            <a class="underline text-sm text-gray-600 hover:text-gray-900" href="{{ route('login') }}">
                {{ __('Bạn đã có tài khoản?') }}
            </a>
        </div>
    </form>
</x-guest-layout>
