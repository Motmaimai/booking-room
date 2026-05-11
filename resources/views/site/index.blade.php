<x-app-layout>
    <div class="sticky top-[80px] z-40 bg-white border-b border-gray-200 py-4 shadow-sm">
        <div class="max-w-[1600px] mx-auto px-6 flex items-center gap-8 overflow-x-auto no-scrollbar">
            @php
                $categories = [
                    ['icon' => 'fa-umbrella-beach', 'label' => 'Ven biển'],
                    ['icon' => 'fa-mountain-sun', 'label' => 'Nông thôn'],
                    ['icon' => 'fa-house-fire', 'label' => 'Thịnh hành'],
                    ['icon' => 'fa-person-swimming', 'label' => 'Hồ bơi tuyệt vời'],
                    ['icon' => 'fa-snowflake', 'label' => 'Bắc cực'],
                    ['icon' => 'fa-campground', 'label' => 'Cắm trại'],
                    ['icon' => 'fa-key', 'label' => 'Nhà mới'],
                ];
            @endphp
            @foreach($categories as $cat)
                <div class="flex flex-col items-center gap-2 min-w-max cursor-pointer opacity-60 hover:opacity-100 hover:border-b-2 border-gray-900 pb-2 transition-all">
                    <i class="fa-solid {{ $cat['icon'] }} text-2xl"></i>
                    <span class="text-xs font-medium">{{ $cat['label'] }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <livewire:hotel-list />
</x-app-layout>
