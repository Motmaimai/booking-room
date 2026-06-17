<?php

use Livewire\Component;
use App\Models\Hotel;
use App\Models\Review;

new class extends Component {
    public Hotel $hotel;

    public function with()
    {
        return [
            'reviews' => $this->hotel->reviews()
                ->where('is_visible', true)
                ->with(['user', 'images'])
                ->latest()
                ->get(),
            'stats' => $this->getStats(),
        ];
    }

    protected function getStats()
    {
        $allReviews = $this->hotel->reviews()->where('is_visible', true);
        $total = $allReviews->count();

        if ($total === 0) return null;

        return [
            'average' => round($allReviews->avg('rating'), 1),
            'total' => $total,
            'cleanliness' => round($allReviews->avg('cleanliness'), 1),
            'service' => round($allReviews->avg('service'), 1),
            'location' => round($allReviews->avg('location'), 1),
            'value' => round($allReviews->avg('value'), 1),
            'stars' => collect(range(5, 1))->mapWithKeys(function ($star) use ($allReviews, $total) {
                $count = (clone $allReviews)->where('rating', $star)->count();
                return [$star => [
                    'count' => $count,
                    'percent' => ($count / $total) * 100
                ]];
            })
        ];
    }
}; ?>

<div class="mt-12 space-y-10">
    @if($stats)
        <div class="grid grid-cols-1 md:grid-cols-3 gap-10 items-start">
            <div class="text-center md:text-left">
                <div class="flex items-baseline gap-2 justify-center md:justify-start">
                    <span class="text-6xl font-black text-gray-900">{{ $stats['average'] }}</span>
                    <span class="text-gray-400 font-bold">/ 5</span>
                </div>
                <div class="flex gap-1 mt-2 justify-center md:justify-start">
                    @for($i=1; $i<=5; $i++)
                        <i class="fa-solid fa-star {{ $i <= round($stats['average']) ? 'text-rose-500' : 'text-gray-200' }}"></i>
                    @endfor
                </div>
                <p class="text-gray-500 text-sm mt-2 font-medium">{{ $stats['total'] }} {{ __('9c2a90a8-af56-4c79-8f62-dc36d033db0d') }}</p>
            </div>

            <div class="space-y-3">
                @foreach($stats['stars'] as $star => $data)
                <div class="flex items-center gap-4">
                    <span class="text-xs font-bold text-gray-600 w-4">{{ $star }}</span>
                    <div class="flex-1 h-2 bg-gray-100 rounded-full overflow-hidden">
                        <div class="h-full bg-rose-500 rounded-full" style="width: {{ $data['percent'] }}%"></div>
                    </div>
                    <span class="text-xs text-gray-400 w-8 text-right">{{ round($data['percent']) }}%</span>
                </div>
                @endforeach
            </div>

            <div class="grid grid-cols-1 gap-4">
                @foreach(['Sạch sẽ' => 'cleanliness', 'Dịch vụ' => 'service', 'Vị trí' => 'location', 'Giá cả' => 'value'] as $label => $key)
                <div class="flex items-center justify-between">
                    <span class="text-sm text-gray-600">{{ $label }}</span>
                    <div class="flex items-center gap-3">
                        <div class="w-24 h-1.5 bg-gray-100 rounded-full">
                            <div class="h-full bg-gray-800 rounded-full" style="width: {{ ($stats[$key] / 5) * 100 }}%"></div>
                        </div>
                        <span class="text-xs font-bold">{{ $stats[$key] }}</span>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-10 border-t pt-10">
            @foreach($reviews as $review)
                <div class="space-y-4">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-gray-200 rounded-full flex items-center justify-center font-bold text-gray-500 overflow-hidden">
                            @if($review->user->profile_photo_path)
                                <img src="{{ Storage::url($review->user->profile_photo_path) }}" class="w-full h-full object-cover">
                            @else
                                {{ substr($review->user->name, 0, 1) }}
                            @endif
                        </div>
                        <div>
                            <h4 class="font-bold text-gray-900">{{ $review->user->name }}</h4>
                            <p class="text-xs text-gray-400">{{ $review->created_at->format('d/m/Y') }}</p>
                        </div>
                    </div>

                    <div class="flex gap-1 text-[10px]">
                        @for($i=1; $i<=5; $i++)
                            <i class="fa-solid fa-star {{ $i <= $review->rating ? 'text-rose-500' : 'text-gray-200' }}"></i>
                        @endfor
                    </div>

                    <p class="text-gray-600 text-sm leading-relaxed">
                        {{ $review->comment }}
                    </p>

                    @if($review->images->count() > 0)
                    <div class="flex gap-2 mt-3">
                        @foreach($review->images as $img)
                            <div class="w-20 h-20 rounded-lg overflow-hidden border border-gray-100">
                                <img src="{{ Storage::url($img->image) }}" class="w-full h-full object-cover hover:scale-110 transition cursor-zoom-in">
                            </div>
                        @endforeach
                    </div>
                    @endif
                </div>
            @endforeach
        </div>
    @else
        <div class="text-center py-10 bg-gray-50 rounded-3xl border-2 border-dashed border-gray-200">
            <i class="fa-solid fa-comment-slash text-4xl text-gray-300 mb-3"></i>
            <p class="text-gray-500">{{ __('6421842a-eea2-46e0-a001-612f64098706') }}</p>
        </div>
    @endif
</div>
