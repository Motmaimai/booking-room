<x-app-layout>
    <div class="max-w-[1200px] mx-auto px-6 py-8">
        <div class="mb-6">
            <h1 class="text-3xl font-semibold text-gray-900">{{ $hotel->name }}</h1>
            <div class="flex items-center gap-4 mt-2 text-sm font-medium">
                <div class="flex items-center gap-1">
                    <i class="fa-solid fa-star text-xs"></i>
                    <span>{{ $hotel->star_rating }} Sao</span>
                </div>
                <span class="underline">{{ $hotel->address }}</span>
            </div>
        </div>

        <div class="grid grid-cols-4 grid-rows-2 gap-2 h-[450px] rounded-2xl overflow-hidden mb-8">
            @php $images = $hotel->images; @endphp

            <div class="col-span-2 row-span-2 bg-gray-100">
                <img src="{{ Storage::url($images->where('is_primary', true)->first()->image ?? $images->first()->image) }}"
                     class="w-full h-full object-cover hover:brightness-90 transition cursor-pointer">
            </div>

            @foreach($images->where('is_primary', false)->take(4) as $img)
                <div class="bg-gray-100">
                    <img src="{{ Storage::url($img->image) }}"
                         class="w-full h-full object-cover hover:brightness-90 transition cursor-pointer">
                </div>
            @endforeach

            @for($i = 0; $i < (4 - $images->where('is_primary', false)->take(4)->count()); $i++)
                <div class="bg-gray-100 flex items-center justify-center">
                    <i class="fa-regular fa-image text-gray-300 text-3xl"></i>
                </div>
            @endfor
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-12">
            <div class="md:col-span-2">
                <div class="border-b pb-8 mb-8">
                    <h2 class="text-2xl font-semibold mb-4">Giới thiệu về chỗ ở này</h2>
                    <p class="text-gray-600 leading-relaxed">
                        {{ $hotel->description ?: 'Chưa có mô tả chi tiết cho khách sạn này.' }}
                    </p>
                </div>

                <div class="border-b pb-8 mb-8">
                    <h2 class="text-xl font-semibold mb-6">Tiện nghi khách sạn</h2>
                    <div class="grid grid-cols-2 gap-y-4">
                        @foreach($hotel->amenities as $amenity)
                            <div class="flex items-center gap-4 text-gray-700">
                                <i class="{{ $amenity->icon }} text-xl w-6"></i>
                                <span>{{ $amenity->name }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="pb-8">
                    <h2 class="text-xl font-semibold mb-6">Quy định chung</h2>
                    <div class="flex gap-12">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-clock-rotate-left text-gray-400"></i>
                            <div>
                                <p class="text-sm font-bold">Nhận phòng</p>
                                <p class="text-gray-500 text-sm">{{ $hotel->checkin_time }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-clock text-gray-400"></i>
                            <div>
                                <p class="text-sm font-bold">Trả phòng</p>
                                <p class="text-gray-500 text-sm">{{ $hotel->checkout_time }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="relative">
                <div class="sticky top-24 p-6 border rounded-2xl shadow-xl bg-white">
                    <div class="flex justify-between items-center mb-6">
                        <div>
                            @php $minPrice = $hotel->roomTypes->min('base_price'); @endphp
                            <span class="text-2xl font-bold">₫{{ number_format($minPrice, 0, ',', '.') }}</span>
                            <span class="text-gray-500 text-sm">/ đêm</span>
                        </div>
                    </div>

                    <div class="border rounded-xl mb-4 overflow-hidden">
                        <div class="grid grid-cols-2 border-b">
                            <div class="p-3 border-r">
                                <label class="block text-[10px] font-bold uppercase">Nhận phòng</label>
                                <input type="text" placeholder="Thêm ngày" class="w-full text-sm border-none p-0 focus:ring-0">
                            </div>
                            <div class="p-3">
                                <label class="block text-[10px] font-bold uppercase">Trả phòng</label>
                                <input type="text" placeholder="Thêm ngày" class="w-full text-sm border-none p-0 focus:ring-0">
                            </div>
                        </div>
                        <div class="p-3">
                            <label class="block text-[10px] font-bold uppercase">Khách</label>
                            <select class="w-full text-sm border-none p-0 focus:ring-0">
                                <option>1 khách</option>
                                <option selected>2 khách</option>
                            </select>
                        </div>
                    </div>

                    <button class="w-full py-3 bg-rose-500 text-white font-bold rounded-xl hover:bg-rose-600 transition shadow-lg">
                        Kiểm tra phòng trống
                    </button>

                    <p class="text-center text-xs text-gray-500 mt-4 italic">Bạn vẫn chưa bị trừ tiền</p>
                </div>
            </div>
        </div>

        <div class="mt-12 border-t pt-12">
            <h2 class="text-2xl font-semibold mb-8">Các loại phòng còn trống</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($hotel->roomTypes as $room)
                    <div class="border rounded-2xl overflow-hidden group hover:shadow-md transition">
                        <div class="aspect-[4/3] bg-gray-100 relative">
                            @php
                                // Lấy ảnh được đánh dấu là chính (is_primary),
                                // nếu không có thì lấy ảnh đầu tiên trong danh sách
                                $primaryRoomImage = $room->images->where('is_primary', true)->first()
                                                    ?? $room->images->first();
                            @endphp

                            <img src="{{ $primaryRoomImage ? Storage::url($primaryRoomImage->image) : 'https://picsum.photos/seed/'.$room->id.'/400/300' }}"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                alt="{{ $room->name }}">

                            <div class="absolute top-3 right-3 bg-white/90 px-2 py-1 rounded-lg text-xs font-bold shadow-sm">
                                ₫{{ number_format($room->base_price, 0, ',', '.') }}
                            </div>
                        </div>

                        <div class="p-4">
                            <h3 class="font-bold text-lg mb-1">{{ $room->name }}</h3>
                            <div class="flex gap-3 text-gray-500 text-xs mb-4">
                                <span><i class="fa-solid fa-user-group mr-1"></i> {{ $room->max_adults }} người</span> {{-- Sử dụng max_adults từ model --}}
                                <span><i class="fa-solid fa-bed mr-1"></i> {{ $room->beds }} giường</span> {{-- Sử dụng số giường beds từ model --}}
                            </div>
                           <a href="{{ route('hotels.booking', $room->id) }}"
                            class="flex items-center justify-center w-full py-2.5 border-2 border-rose-500 text-rose-500 font-bold rounded-xl hover:bg-rose-50 transition-all duration-200 text-sm">
                                Chọn phòng này
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <section id="review-section" class="mt-16 border-t pt-16">
            <div class="max-w-7xl mx-auto px-4">
                <h2 class="text-3xl font-bold mb-8">Đánh giá từ cộng đồng</h2>
                <livewire:hotel-reviews :hotel="$hotel" />

                <div class="mt-20">
                    <livewire:hotel-reviews-list :hotel="$hotel" />
                </div>
            </div>
        </section>
    </div>
</x-app-layout>
