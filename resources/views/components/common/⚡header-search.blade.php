<?php

use Livewire\Component;

new class extends Component
{
    public $search = '';

    public function getProvincesProperty()
    {
        $allProvinces = config('locations.vne_provinces', []);

        if (empty($this->search)) return [];

        return array_filter($allProvinces, function($name) {
            return str_contains(mb_strtolower($name), mb_strtolower($this->search));
        });
    }

    public function selectProvince($key)
    {
        return redirect()->route('place.index', ['province' => $key]);
    }

    public function selectFirstResult()
    {
        $results = $this->provinces; // Gọi qua computed property
        if (!empty($results)) {
            // Lấy key của phần tử đầu tiên
            $firstKey = array_key_first($results);
            return $this->selectProvince($firstKey);
        }
    }
}; ?>

<div x-data="{ openSearch: false }"
     @open-search.window="openSearch = true"
     @keydown.escape.window="openSearch = false">

    <div class="hidden lg:flex items-center p-4">
        <div class="flex items-center border border-gray-300 rounded-full p-2 shadow-sm hover:shadow-md transition cursor-pointer bg-white">
            <a href="{{ route('place.index') }}" class="px-5 py-2 font-semibold text-sm text-[#222222] hover:bg-gray-100 rounded-full transition-colors">{{ __('fd16794e-5970-480b-b2bb-5ddc28f71b04') }}</a>
            <div class="h-6 w-[1px] bg-gray-200"></div>

            <a href="{{ route('itinerary.index') }}" class="px-5 py-2 font-semibold text-sm text-[#222222] hover:bg-gray-100 rounded-full transition-colors">Lịch trình du lịch</a>
            <div class="h-6 w-[1px] bg-gray-200"></div>

            <a href="{{ route('hotel.index') }}" class="px-5 py-2 font-semibold text-sm text-[#222222] hover:bg-gray-100 rounded-full transition-colors">{{ __('55cde8bc-3e6d-40c9-9a1c-da5aabfe1290') }}</a>
            <div class="h-6 w-[1px] bg-gray-200"></div>

            <div @click="$dispatch('open-search')" class="flex items-center pl-4 pr-1 gap-3 group">
                <span class="text-gray-700 text-sm group-hover:text-black transition-colors font-medium">{{ __('245a2931-7946-4658-acd9-95d0b4f387e6') }}</span>
                <div class="bg-rose-500 p-2.5 rounded-full text-white group-hover:bg-rose-600 transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <div x-show="openSearch"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="fixed inset-0 z-[100] flex items-start justify-center pt-20 bg-black/50 backdrop-blur-sm px-4"
         style="display: none;">

        <div @click.away="openSearch = false" class="bg-white w-full max-w-2xl rounded-3xl shadow-2xl overflow-hidden">
            <div class="p-6">
                <div class="flex items-center gap-4 border-b-2 border-rose-500 pb-2">
                    <i class="fa-solid fa-magnifying-glass text-gray-400"></i>
                    <input type="text"
                            placeholder="{{ __('8b2c9f56-f22a-4ac0-810e-942b4906c0a3') }}"
                            class="w-full border-none focus:ring-0 text-lg font-medium"
                            wire:model.live.debounce.300ms="search"
                            x-init="$watch('openSearch', value => value && $nextTick(() => $el.focus()))"
                            wire:keydown.enter.prevent="selectFirstResult">

                    <button @click="openSearch = false">
                        <i class="fa-solid fa-xmark text-xl hover:text-rose-500 transition-colors"></i>
                    </button>
                </div>

                <div class="mt-4 max-h-[60vh] overflow-y-auto custom-scrollbar">
                    @if(!empty($search))
                        @forelse($this->provinces as $key => $name)
                            <button wire:click="selectProvince('{{ $key }}')"
                                    class="w-full flex items-center gap-3 p-4 hover:bg-rose-50 rounded-2xl transition-all group text-left mb-1">
                                <div class="bg-gray-100 p-2 rounded-lg group-hover:bg-rose-100 transition-colors">
                                    <i class="fa-solid fa-location-dot text-gray-500 group-hover:text-rose-500"></i>
                                </div>
                                <span class="text-gray-700 font-semibold">{{ __($name) }}</span>
                            </button>
                        @empty
                            <div class="p-8 text-center text-gray-500">
                                <p class="italic text-lg">{{ __('d8de3b0d-9b4c-4602-a10d-b8a2280d7f6d') }} "{{ $search }}"</p>
                            </div>
                        @endforelse
                    @else
                        <div class="p-8 text-center">
                            <p class="text-gray-400">{{ __('c33dc9ed-a401-4c91-a932-459197e15a88') }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
