<?php

use Livewire\Component;
use App\Models\Place;
use Illuminate\Support\Collection;

new class extends Component {
    public function with(): array
    {
        return [
            'trendingPlaces' => Place::with('category.translations')
                ->where('is_published', true)
                ->withCount('likes')
                ->with(['user', 'primaryImage'])
                ->orderByDesc('likes_count')
                ->take(10)
                ->get(),
        ];
    }
}; ?>

<div class="max-w-7xl mx-auto px-4 py-8 md:py-16">
    <div class="mb-12 md:mb-20" x-data="{
        scrollNext() { $refs.slider.scrollBy({ left: 400, behavior: 'smooth' }) },
        scrollPrev() { $refs.slider.scrollBy({ left: -400, behavior: 'smooth' }) }
    }">
        <div class="flex items-center justify-between mb-6 md:mb-10">
            <h2 class="text-xl md:text-2xl font-bold text-gray-900 flex items-center gap-3">
                <span class="w-2 h-8 bg-[#5f5cf0] rounded-full"></span>
                {{ __('7cb410f5-3cec-4701-bd59-b29c616f1827') }}
            </h2>
            <div class="flex gap-2">
                <button @click="scrollPrev" class="p-2 border rounded-full hover:bg-gray-100 active:scale-95 transition-all">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                </button>
                <button @click="scrollNext" class="p-2 border rounded-full hover:bg-gray-100 active:scale-95 transition-all">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 md:h-[600px]">
            <div class="md:col-span-3 overflow-hidden relative">
                <div x-ref="slider"
                    class="flex gap-4 overflow-x-auto snap-x snap-mandatory no-scrollbar h-[350px] md:h-full pb-4"
                    style="scrollbar-width: none; -ms-overflow-style: none;">

                    @foreach($trendingPlaces as $index => $place)
                        <a href="{{ route('place.detail',['slug' => $place->slug]) }}" class="{{ $index % 2 == 0 ? 'min-w-[80%] md:min-w-[65%]' : 'min-w-[70%] md:min-w-[32%]' }} snap-start rounded-[2rem] overflow-hidden relative group cursor-pointer border shadow-sm">
                            <div class="absolute inset-0 bg-gray-200 transition-transform duration-700 group-hover:scale-110">
                                @if($place->primaryImage)
                                    <img src="{{ asset('storage/' . $place->primaryImage->image) }}" class="w-full h-full object-cover" alt="{{ $place->title }}">
                                @else
                                    <div class="w-full h-full bg-gradient-to-br from-[#5f5cf0] to-[#7b79ff] opacity-80"></div>
                                @endif
                            </div>

                            <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/20 to-transparent"></div>

                            <div class="absolute bottom-0 inset-x-0 p-6 md:p-8 text-white">
                                @if($index === 0)
                                    <span class="bg-white/20 backdrop-blur-md px-3 py-1 rounded-full text-xs font-medium mb-2 md:mb-3 inline-block">🔥 {{ __('3db4bdfe-294e-409a-ac31-3e0d9bd927fe') }}</span>
                                @endif

                                <h3 class="{{ $index % 2 == 0 ? 'text-xl md:text-2xl' : 'text-base md:text-lg' }} font-bold line-clamp-2">
                                    {{ $place->title }}
                                </h3>

                                <p class="text-white/70 mt-1.5 md:mt-2 text-xs md:text-sm">
                                    {{ __('35c0aded-5aed-4e40-bcef-950ccb4f19cc') }} {{ $place->user->name ?? 'Người dùng' }} • {{ $place->created_at->diffForHumans() }}
                                </p>

                                <div class="flex items-center gap-3 mt-3 md:mt-4">
                                    <span class="flex items-center gap-1 text-xs md:text-sm bg-white/10 backdrop-blur-sm px-2 py-1 rounded-lg">
                                        ❤️ {{ number_format($place->likes_count) }}
                                    </span>
                                    @if ($place->province)
                                    <span class="text-white/80 text-xs md:text-sm">
                                        📍 {{ $place->province->name }}
                                    </span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="md:col-span-1 grid grid-cols-2 md:grid-cols-1 md:grid-rows-2 gap-4">
                <!-- Mục 1 -->
                <div class="rounded-2xl md:rounded-[2rem] overflow-hidden relative group cursor-pointer border shadow-sm bg-gray-50 flex items-center justify-center p-4 md:p-6 text-center hover:bg-gray-100 transition-colors">
                    <div>
                        <div class="w-10 h-10 md:w-12 md:h-12 bg-blue-100 text-[#5f5cf0] rounded-full flex items-center justify-center mx-auto mb-2 md:mb-4">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 md:h-6 md:w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10l4 4v10a2 2 0 01-2 2z" /></svg>
                        </div>
                        <p class="font-bold text-gray-800 text-xs md:text-base line-clamp-1">{{ __('e4ae076d-287e-400b-bd5a-10407edaf499') }}</p>
                        <a href="{{ route('place.index') }}" class="text-[#5f5cf0] text-xs md:text-sm font-semibold mt-1 md:mt-2 inline-block transition-transform group-hover:translate-x-1">Xem list →</a>
                    </div>
                </div>

                <div class="rounded-2xl md:rounded-[2rem] overflow-hidden relative group cursor-pointer border shadow-sm bg-[#f8fafc] flex flex-col items-center justify-center p-4 md:p-6 hover:border-orange-200 transition-all text-center">
                    <a href="{{ route('user.dashboard') }}" class="w-10 h-10 md:w-14 md:h-14 bg-orange-100 rounded-xl md:rounded-2xl flex items-center justify-center text-orange-500 mb-2 md:mb-4 group-hover:rotate-12 transition-transform shadow-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 md:h-8 md:w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                    </a>
                    <a href="{{ route('user.dashboard') }}" class="font-bold text-gray-900 text-xs md:text-base leading-tight line-clamp-2">{{ __('6740a27b-5393-44a7-8d2a-89468672cbe5') }}</a>
                    <p class="text-[10px] md:text-xs text-gray-400 mt-1 md:mt-2 italic">{{ __('d06df3d2-af79-4502-908d-f43904d58893') }} 🎁</p>
                </div>
            </div>
        </div>
    </div>

    <div class="grid md:grid-cols-2 gap-4 md:gap-6 items-center">
        <div class="p-6 md:p-10 rounded-2xl md:rounded-[2.5rem] bg-[#5f5cf0] text-white flex flex-col justify-between h-full shadow-xl shadow-blue-200">
            <div>
                <h3 class="text-xl md:text-3xl font-bold mb-2 md:mb-4">{{ __('5b9d4cfc-c117-4c0f-8e6b-e420546c8c68') }}</h3>
                <p class="text-blue-100 text-sm md:text-lg mb-6 md:mb-8">{{ __('e8472d66-cf57-4961-97ce-3666e43c07e7') }}</p>
            </div>
            <div class="flex items-center justify-between">
                <a href="{{ route('register') }}" class="bg-white text-[#5f5cf0] px-6 py-2.5 md:px-8 md:py-3 rounded-xl md:rounded-2xl font-bold text-sm md:text-base hover:shadow-lg transition-all">{{ __('56c2fc32-531f-4e5e-a536-983c1402fcd0') }}</a>
            </div>
        </div>

        <div class="p-6 md:p-10 rounded-2xl md:rounded-[2.5rem] bg-gray-900 text-white flex flex-col justify-between h-full shadow-xl shadow-gray-200">
            <div>
                <h3 class="text-xl md:text-3xl font-bold mb-2 md:mb-4">{{ __('8c844284-af58-4dca-9152-0214e8585b04') }}</h3>
                <p class="text-gray-400 text-sm md:text-lg mb-6 md:mb-8">{{ __('28bd1410-a2ad-4f03-b05a-6c76c0a9d139') }}</p>
            </div>
            <div class="flex items-center justify-between">
                <a href="{{ route('register') }}" class="bg-[#7b79ff] text-white px-6 py-2.5 md:px-8 md:py-3 rounded-xl md:rounded-2xl font-bold text-sm md:text-base hover:shadow-lg transition-all">{{ __('141c84fe-5ac1-4583-9f40-5fecbc876c13') }}</a>
            </div>
        </div>
    </div>
</div>
