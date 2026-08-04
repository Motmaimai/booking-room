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
                'image' => $place->primaryImage->image,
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

<div class="w-full grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 gap-3 lg:gap-4 relative h-[300px] sm:h-[400px] lg:h-[400px] overflow-hidden rounded-2xl border border-slate-100 bg-slate-50/50 p-1.5 lg:p-2">

    <style>
        @keyframes scrollUp {
            0% { transform: translateY(0); }
            100% { transform: translateY(-50%); }
        }
        .animate-scroll-up {
            animation: scrollUp 20s linear infinite;
        }
        .animate-scroll-up-delayed {
            animation: scrollUp 25s linear infinite;
        }
    </style>

    <div class="absolute inset-x-0 top-0 h-10 lg:h-16 bg-gradient-to-b from-white to-transparent z-20 pointer-events-none"></div>
    <div class="absolute inset-x-0 bottom-0 h-10 lg:h-16 bg-gradient-to-t from-white to-transparent z-20 pointer-events-none"></div>

    <div class="relative h-full overflow-hidden group/left">
        <div class="space-y-3 lg:space-y-4 animate-scroll-up group-hover/left:[animation-play-state:paused] cursor-pointer origin-top">
            @foreach($leftColPlaces as $item)
                <div class="transform scale-95 sm:scale-100 transition-transform origin-top">
                    @include('livewire.partials.hero-card', ['item' => $item])
                </div>
            @endforeach
            @foreach($leftColPlaces as $item)
                <div class="transform scale-95 sm:scale-100 transition-transform origin-top">
                    @include('livewire.partials.hero-card', ['item' => $item])
                </div>
            @endforeach
        </div>
    </div>

    <div class="relative h-full overflow-hidden hidden sm:block group/right pt-6 lg:pt-12">
        <div class="space-y-3 lg:space-y-4 animate-scroll-up-delayed group-hover/right:[animation-play-state:paused] cursor-pointer origin-top">
            @foreach($rightColPlaces as $item)
                @include('livewire.partials.hero-card', ['item' => $item])
            @endforeach
            @foreach($rightColPlaces as $item)
                @include('livewire.partials.hero-card', ['item' => $item])
            @endforeach
        </div>
    </div>

</div>
