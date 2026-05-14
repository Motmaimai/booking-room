<x-app-layout>
    <div class="max-w-[1200px] mx-auto px-6 py-8">

        <livewire:hotel-detail :hotel="$hotel" />

        <div class="mt-16 border-t border-gray-100 pt-12">
            <h2 class="text-2xl font-black mb-8 uppercase tracking-tight">Các loại phòng còn trống</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                @foreach($hotel->roomTypes as $room)
                    @continue(!$room->is_active) {{-- Chỉ hiện phòng đang active --}}

                    <div class="bg-white border border-gray-100 rounded-[2rem] overflow-hidden group hover:shadow-2xl hover:shadow-gray-200 transition-all duration-500 flex flex-col">
                        {{-- Image Header --}}
                        <div class="aspect-[4/3] bg-gray-100 relative overflow-hidden">
                            @php
                                $primaryRoomImage = $room->images->where('is_primary', true)->first() ?? $room->images->first();
                            @endphp

                            <img src="{{ $primaryRoomImage ? Storage::url($primaryRoomImage->image) : 'https://picsum.photos/seed/'.$room->id.'/400/300' }}"
                                class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700"
                                alt="{{ $room->name }}">

                            {{-- Badge Giá --}}
                            <div class="absolute top-4 right-4 bg-white/95 backdrop-blur-sm px-3 py-1.5 rounded-xl shadow-sm border border-gray-100">
                                <span class="text-rose-500 font-black text-sm">₫{{ number_format($room->base_price, 0, ',', '.') }}</span>
                                <span class="text-[9px] text-gray-400 font-bold uppercase tracking-tighter">/đêm</span>
                            </div>

                            {{-- Badge Diện tích --}}
                            <div class="absolute bottom-4 left-4 bg-gray-900/60 backdrop-blur-md px-3 py-1 rounded-lg">
                                <span class="text-white text-[10px] font-bold uppercase tracking-widest">
                                    <i class="fa-solid fa-maximize mr-1 text-rose-400"></i> {{ $room->room_size }} m²
                                </span>
                            </div>
                        </div>

                        {{-- Content --}}
                        <div class="p-6 flex-1 flex flex-col">
                            <div class="flex-1">
                                <h3 class="font-black text-lg mb-2 uppercase tracking-tighter text-gray-900 group-hover:text-rose-500 transition-colors">
                                    {{ $room->name }}
                                </h3>

                                {{-- Room Stats Grid --}}
                                <div class="grid grid-cols-2 gap-y-3 gap-x-2 mb-4">
                                    <div class="flex items-center text-[11px] font-bold text-gray-500 uppercase tracking-tighter">
                                        <i class="fa-solid fa-user-group w-5 text-rose-400"></i>
                                        <span>{{ $room->max_adults }} Lớn, {{ $room->max_children }} Trẻ em</span>
                                    </div>
                                    <div class="flex items-center text-[11px] font-bold text-gray-500 uppercase tracking-tighter">
                                        <i class="fa-solid fa-bed w-5 text-rose-400"></i>
                                        <span>{{ $room->beds }} Giường / {{ $room->bedrooms }} Phòng ngủ</span>
                                    </div>
                                    <div class="flex items-center text-[11px] font-bold text-gray-500 uppercase tracking-tighter">
                                        <i class="fa-solid fa-bath w-5 text-rose-400"></i>
                                        <span>{{ $room->bathrooms }} Phòng tắm</span>
                                    </div>
                                    <div class="flex items-center text-[11px] font-bold text-gray-500 uppercase tracking-tighter">
                                        <i class="fa-solid fa-box-open w-5 text-rose-400"></i>
                                        <span>Số lượng : {{ $room->quantity }} phòng</span>
                                    </div>
                                </div>

                                {{-- Description --}}
                                <p class="text-gray-500 text-xs italic line-clamp-2 mb-6 leading-relaxed">
                                    {{ $room->description }}
                                </p>
                            </div>

                            {{-- Action Button --}}
                            <a href="{{ route('hotels.booking', $room->id) }}"
                            class="flex items-center justify-center w-full py-4 bg-gray-50 group-hover:bg-rose-500 text-gray-900 group-hover:text-white font-black uppercase tracking-[0.2em] rounded-2xl transition-all duration-300 text-[10px] shadow-sm">
                                <span>Chọn phòng này</span>
                                <i class="fa-solid fa-arrow-right ml-2 opacity-0 group-hover:opacity-100 group-hover:translate-x-1 transition-all"></i>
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
