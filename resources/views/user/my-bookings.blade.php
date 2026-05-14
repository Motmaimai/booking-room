<x-app-layout>
    <div class="max-w-[1000px] mx-auto px-6 py-16">
        <div class="mb-12 flex justify-between items-end">
            <div>
                <h1 class="text-4xl font-black text-gray-900 uppercase tracking-tighter leading-tight">
                    Lịch sử đặt phòng
                </h1>
                <p class="text-gray-400 font-bold italic text-sm mt-2">
                    Quản lý và theo dõi các kỳ nghỉ của Nhất
                </p>
            </div>
            <div class="flex gap-2">
                <div class="w-12 h-12 rounded-2xl bg-gray-900 text-white flex items-center justify-center shadow-lg">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
            </div>
        </div>

        {{-- Gọi Livewire Component --}}
        <livewire:user.booking-history />

    </div>
</x-app-layout>
