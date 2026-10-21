<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Place;

new class extends Component
{
    public function with()
    {
        $totalPlacesCount = Place::where('is_published', true)->count();

        $trendingPlaces = Place::where('is_published', true)
            ->withCount('likes')
            ->with(['primaryImage','province', 'category'])
            ->orderByDesc('likes_count')
            ->orderByDesc('views')
            ->take(10)
            ->get();

        $placesData = $trendingPlaces->map(function ($place, $index) {
            return [
                'rank' => $index + 1,
                'title' => $place->title,
                'slug' => $place->slug,
                'province' => $place->province->name ?? null,
                'category' => $place->category->name ?? null,
                'likes_count' => $place->likes_count,
                'image' => $place->primaryImage?->image,
            ];
        });

        $leftColPlaces = $placesData->slice(0, 5);
        $rightColPlaces = $placesData->slice(5, 10);


        return [
            'totalPlacesCount' => $totalPlacesCount,
            'leftColPlaces' => $leftColPlaces,
            'rightColPlaces' => $rightColPlaces,
        ];
    }
}
?>

<div class="ck-motion-safe w-full grid grid-cols-2 gap-3 lg:gap-4 relative h-[340px] sm:h-[420px] lg:h-[480px] overflow-hidden px-1"
     aria-label="{{ __('34f70454-82e7-43ea-b724-e4eef44a64b1') }}">

    <style>
        @keyframes scrollUp {
            0% { transform: translateY(0); }
            100% { transform: translateY(-50%); }
        }
        .animate-scroll-up {
            animation: scrollUp 28s linear infinite;
        }
        .animate-scroll-up-delayed {
            animation: scrollUp 34s linear infinite;
        }
    </style>

    {{-- làm mờ hai đầu cho cảm giác cuộn vô tận trên nền giấy --}}
    <div class="absolute inset-x-0 top-0 h-12 lg:h-16 bg-gradient-to-b from-paper to-transparent z-20 pointer-events-none"></div>
    <div class="absolute inset-x-0 bottom-0 h-12 lg:h-16 bg-gradient-to-t from-paper to-transparent z-20 pointer-events-none"></div>

    @if($leftColPlaces->isEmpty())
        <div class="col-span-2 flex flex-col items-center justify-center gap-2 text-center text-ink/50">
            <i class="fa-regular fa-images text-3xl" aria-hidden="true"></i>
            <p class="text-sm font-medium">{{ __('0153275f-e562-463a-bf4e-98a320e08610') }}</p>
        </div>
    @else
        @foreach([[$leftColPlaces, 'animate-scroll-up', 'pt-2'], [$rightColPlaces, 'animate-scroll-up-delayed', 'pt-16']] as [$column, $animation, $offset])
            <div class="relative h-full overflow-hidden group/col {{ $offset }}">
                <div class="space-y-6 {{ $animation }} group-hover/col:[animation-play-state:paused] group-focus-within/col:[animation-play-state:paused]">
                    {{-- Lặp 2 lần để chạy vòng liền mạch; bản lặp bị ẩn khỏi trình đọc màn hình & tab --}}
                    @foreach([false, true] as $isClone)
                        @foreach($column as $item)
                            @include('livewire.partials.hero-card', ['item' => $item, 'isClone' => $isClone])
                        @endforeach
                    @endforeach
                </div>
            </div>
        @endforeach
    @endif

</div>
