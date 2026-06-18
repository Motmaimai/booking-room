<x-app-layout>
    <div class="min-h-screen bg-[#f7f7f7] py-12">
        <div class="max-w-4xl mx-auto px-6">
            <div class="mb-8">
                <h1 class="text-3xl font-semibold text-[#222222]">Đăng tải chỗ ở mới</h1>
                <p class="text-gray-500 mt-2">Chia sẻ không gian của bạn với thế giới và bắt đầu kiếm thu nhập.</p>
            </div>

            <form action="#" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="space-y-6">

                    <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-200">
                        <h2 class="text-xl font-semibold mb-6 flex items-center gap-2">
                            <span class="w-8 h-8 bg-rose-500 text-white rounded-full flex items-center justify-center text-sm">1</span>
                            Thông tin cơ bản
                        </h2>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Tiêu đề bài đăng</label>
                                <input type="text" placeholder="{{ __('67efa91c-78a9-4e5e-ac83-d2c7cdcd7708') }}"
                                    class="w-full border-gray-300 rounded-lg focus:ring-rose-500 focus:border-rose-500 p-3">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Loại chỗ ở</label>
                                <select class="w-full border-gray-300 rounded-lg focus:ring-rose-500 focus:border-rose-500 p-3">
                                    <option>Toàn bộ căn hộ</option>
                                    <option>Phòng riêng</option>
                                    <option>Khách sạn boutique</option>
                                    <option>Nhà nghỉ dưỡng</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Địa điểm</label>
                                <input type="text" placeholder="Quận 1, Hồ Chí Minh"
                                    class="w-full border-gray-300 rounded-lg focus:ring-rose-500 focus:border-rose-500 p-3">
                            </div>
                        </div>
                    </div>

                    <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-200">
                        <h2 class="text-xl font-semibold mb-6 flex items-center gap-2">
                            <span class="w-8 h-8 bg-rose-500 text-white rounded-full flex items-center justify-center text-sm">2</span>
                            Hình ảnh không gian
                        </h2>

                        <div class="border-2 border-dashed border-gray-300 rounded-2xl p-12 text-center hover:border-rose-400 transition cursor-pointer bg-gray-50">
                            <i class="fa-solid fa-cloud-arrow-up text-4xl text-gray-400 mb-4"></i>
                            <p class="text-lg font-medium">Kéo thả ảnh vào đây hoặc nhấp để chọn</p>
                            <p class="text-sm text-gray-500 mt-1">Tối thiểu 5 ảnh để đạt hiệu quả tốt nhất</p>
                            <input type="file" multiple class="hidden">
                        </div>
                    </div>

                    <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-200">
                        <h2 class="text-xl font-semibold mb-6 flex items-center gap-2">
                            <span class="w-8 h-8 bg-rose-500 text-white rounded-full flex items-center justify-center text-sm">3</span>
                            Tiện nghi có sẵn
                        </h2>

                        <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                            @php
                                $amenities = [
                                    ['icon' => 'fa-wifi', 'label' => 'Wifi'],
                                    ['icon' => 'fa-snowflake', 'label' => 'Máy lạnh'],
                                    ['icon' => 'fa-kitchen-set', 'label' => 'Bếp'],
                                    ['icon' => 'fa-tv', 'label' => 'Tivi'],
                                    ['icon' => 'fa-car', 'label' => 'Chỗ để xe'],
                                    ['icon' => 'fa-person-swimming', 'label' => 'Hồ bơi'],
                                ];
                            @endphp
                            @foreach($amenities as $item)
                            <label class="flex items-center p-4 border border-gray-200 rounded-xl cursor-pointer hover:border-black transition">
                                <input type="checkbox" class="w-5 h-5 text-rose-500 border-gray-300 rounded focus:ring-rose-500">
                                <span class="ml-3 flex items-center gap-2">
                                    <i class="fa-solid {{ $item['icon'] }} text-gray-600"></i>
                                    {{ $item['label'] }}
                                </span>
                            </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-200">
                        <h2 class="text-xl font-semibold mb-6 flex items-center gap-2">
                            <span class="w-8 h-8 bg-rose-500 text-white rounded-full flex items-center justify-center text-sm">4</span>
                            Thiết lập mức giá
                        </h2>

                        <div class="flex items-center gap-4">
                            <div class="relative flex-1">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold text-gray-500 text-xl">₫</span>
                                <input type="number" placeholder="0"
                                    class="w-full border-gray-300 rounded-lg focus:ring-rose-500 focus:border-rose-500 p-4 pl-10 text-2xl font-bold">
                            </div>
                            <span class="text-gray-500 font-medium">/ đêm</span>
                        </div>

                        <div class="mt-8 p-4 bg-rose-50 rounded-xl border border-rose-100">
                            <p class="text-sm text-rose-800">
                                <strong>Mẹo:</strong> Những chỗ ở có giá cạnh tranh trong khu vực thường nhận được nhiều lượt đặt hơn 25%.
                            </p>
                        </div>
                    </div>

                    <div class="flex justify-between items-center pt-6">
                        <button type="button" class="px-6 py-3 font-semibold underline hover:bg-gray-200 rounded-lg transition">Hủy bỏ</button>
                        <button type="submit" class="px-10 py-3 bg-rose-500 text-white font-bold rounded-lg hover:bg-rose-600 shadow-lg transition">
                            Đăng bài ngay
                        </button>
                    </div>

                </div>
            </form>
        </div>
    </div>
</x-app-layout>
