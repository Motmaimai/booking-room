<x-app-layout>
    <div class="min-h-screen bg-[#f7f7f7] py-12">
        <div class="max-w-5xl mx-auto px-6">
            <div class="flex justify-between items-end mb-8">
                <div>
                    <h1 class="text-3xl font-semibold text-[#222222]">Thiết lập Khách sạn / Nhà nghỉ</h1>
                    <p class="text-gray-500 mt-2">Quản lý các loại phòng và tiện ích khách sạn của bạn.</p>
                </div>
                <span class="text-sm font-medium bg-blue-100 text-blue-700 px-3 py-1 rounded-full">Chế độ Doanh nghiệp</span>
            </div>

            <div class="space-y-8">
                <livewire:hotel.info-manager :hotel="$hotel" />

                 <livewire:hotel.image-manager :hotel="$hotel" />

                <livewire:hotel.room-type-manager :hotel="$hotel" />

                <livewire:hotel.amenities-manager :hotel="$hotel" />

            </div>
        </div>
    </div>
</x-app-layout>
