<?php

use Livewire\Component;
use App\Models\Hotel;
use App\Models\Review;
use Livewire\Attributes\On;

new class extends Component {
    public Hotel $hotel;

    public $showReviewSlider = false;
    public $currentReviewImages = [];
    public $currentImageIndex = 0;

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

    #[On('review-added')]
    public function refreshReviews()
    {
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

    public function openReviewSlider($imagesJson, $index = 0)
    {
        $this->currentReviewImages = json_decode($imagesJson, true);
        $this->currentImageIndex = $index;
        $this->showReviewSlider = true;
    }

    public function closeReviewSlider()
    {
        $this->showReviewSlider = false;
    }

    public function nextImage()
    {
        $this->currentImageIndex = ($this->currentImageIndex + 1) % count($this->currentReviewImages);
    }

    public function prevImage()
    {
        $this->currentImageIndex = ($this->currentImageIndex - 1 + count($this->currentReviewImages)) % count($this->currentReviewImages);
    }

}; ?>

<div class="space-y-8">
    @if($stats)
        {{-- Bảng điểm --}}
        <div class="grid grid-cols-1 gap-6 rounded-[1.75rem] bg-white p-5 shadow-[0_18px_36px_-24px_rgba(20,33,61,0.45)] ring-1 ring-ink/5 sm:grid-cols-[auto,1fr] md:p-7">
            <div class="flex items-center gap-4 sm:flex-col sm:justify-center sm:gap-2 sm:border-r sm:border-dashed sm:border-paper-300 sm:pr-7">
                <span class="ck-postmark h-24 w-24 border-rose-400 text-rose-500">
                    <span class="font-display text-3xl normal-case">{{ number_format($stats['average'], 1) }}</span>
                    <span class="mt-1 text-[8px] tracking-widest">/ 5</span>
                </span>
                <div class="sm:text-center">
                    <div class="flex gap-0.5 text-sm sm:justify-center" aria-label="{{ $stats['average'] }} / 5">
                        @for($i = 1; $i <= 5; $i++)
                            <i class="fa-solid fa-star {{ $i <= round($stats['average']) ? 'text-amber-400' : 'text-ink/15' }}" aria-hidden="true"></i>
                        @endfor
                    </div>
                    <p class="mt-1 text-xs font-semibold text-ink/50">{{ $stats['total'] }} {{ __('9c2a90a8-af56-4c79-8f62-dc36d033db0d') }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <ul class="space-y-2" aria-label="{{ __('60981bf4-9e61-4aee-be09-b0ba2c39d7b1') }}">
                    @foreach($stats['stars'] as $star => $data)
                        <li class="flex items-center gap-3 text-xs">
                            <span class="w-7 shrink-0 font-bold text-ink/60">{{ $star }}<i class="fa-solid fa-star ml-0.5 text-[9px] text-amber-400" aria-hidden="true"></i></span>
                            <span class="h-2 flex-1 overflow-hidden rounded-full bg-paper-100" aria-hidden="true">
                                <span class="block h-full rounded-full bg-rose-500" style="width: {{ $data['percent'] }}%"></span>
                            </span>
                            <span class="w-9 shrink-0 text-right tabular-nums text-ink/40">{{ round($data['percent']) }}%</span>
                        </li>
                    @endforeach
                </ul>

                <dl class="space-y-2.5">
                    @foreach(config('review_criteria.criteria') as $key => $label)
                        <div class="flex items-center justify-between gap-3 text-xs">
                            <dt class="text-ink/70">{{ __($label) }}</dt>
                            <dd class="flex items-center gap-2">
                                <span class="h-1.5 w-20 overflow-hidden rounded-full bg-paper-100" aria-hidden="true">
                                    <span class="block h-full rounded-full bg-stamp-teal" style="width: {{ ($stats[$key] / 5) * 100 }}%"></span>
                                </span>
                                <span class="w-6 text-right font-bold tabular-nums text-ink">{{ $stats[$key] }}</span>
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </div>

        {{-- Lưu bút của khách --}}
        <ul class="grid grid-cols-1 items-start gap-6 md:grid-cols-2 md:gap-7">
            @foreach($reviews as $review)
                <li wire:key="review-{{ $review->id }}"
                    class="ck-tape relative bg-white p-5 pt-6 shadow-[0_14px_28px_-18px_rgba(20,33,61,0.45)] ring-1 ring-ink/5 transition ck-motion-safe {{ $loop->odd ? 'md:-rotate-[0.6deg]' : 'md:rotate-[0.6deg]' }} hover:rotate-0">
                    <article class="space-y-3">
                        <header class="flex items-center gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-full bg-rose-100 font-display font-semibold text-rose-600">
                                @if($review->user?->avatar)
                                    <img src="{{ $review->user->avatar_url }}" alt="" class="h-full w-full object-cover">
                                @else
                                    <span aria-hidden="true">{{ mb_strtoupper(mb_substr($review->user?->name ?? '?', 0, 1)) }}</span>
                                @endif
                            </span>
                            <div class="min-w-0 flex-1">
                                <h4 class="truncate font-semibold text-ink">{{ $review->user?->name ?? __('74313bfe-6926-43c7-89dc-9394d068a3e1') }}</h4>
                                <p class="text-[11px] text-ink/40"><time datetime="{{ $review->created_at->toDateString() }}">{{ $review->created_at->format('d/m/Y') }}</time></p>
                            </div>
                            <span class="flex shrink-0 gap-0.5 text-[10px]" aria-label="{{ $review->rating }} / 5">
                                @for($i = 1; $i <= 5; $i++)
                                    <i class="fa-solid fa-star {{ $i <= $review->rating ? 'text-amber-400' : 'text-ink/15' }}" aria-hidden="true"></i>
                                @endfor
                            </span>
                        </header>

                        <p class="text-sm leading-relaxed text-ink/75">“{{ $review->comment }}”</p>

                        @if($review->images->count() > 0)
                            <div class="flex flex-wrap gap-2.5 pt-1">
                                @foreach($review->images as $index => $img)
                                    <button type="button" wire:click="openReviewSlider('{{ $review->images->pluck('image')->toJson() }}', {{ $index }})"
                                        aria-label="{{ __('4efcc25a-a046-49a0-a297-7ef9a0bb9caf') }} {{ $index + 1 }}"
                                        class="ck-focus h-16 w-16 bg-white p-1 pb-2.5 shadow-md ring-1 ring-ink/5 transition hover:rotate-0 hover:scale-105 {{ $loop->odd ? '-rotate-3' : 'rotate-2' }}">
                                        <x-common.responsive-image :path="$img->image" sizes="64px" class="h-full w-full object-cover" />
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </article>
                </li>
            @endforeach
        </ul>
    @else
        <div class="flex flex-col items-center gap-3 rounded-[2rem] border-2 border-dashed border-paper-300 bg-white/60 px-6 py-14 text-center">
            <span class="ck-postmark h-20 w-20 border-ink/30 text-ink/40" aria-hidden="true">
                <i class="fa-regular fa-comment-dots text-xl"></i>
                <span class="mt-1 text-[7px] tracking-widest">Note</span>
            </span>
            <p class="font-display text-lg font-semibold text-ink">{{ __('6421842a-eea2-46e0-a001-612f64098706') }}</p>
            <p class="font-hand text-xl text-ink/60">{{ __('6bcd7b36-ed5f-4c47-adef-a3d52e6994e1') }}</p>
        </div>
    @endif

    @if($showReviewSlider && count($currentReviewImages) > 0)
        <x-common.photo-viewer :src="Storage::url($currentReviewImages[$currentImageIndex])" :caption="$hotel->name"
            :index="$currentImageIndex" :total="count($currentReviewImages)"
            close="closeReviewSlider" prev="prevImage" next="nextImage" />
    @endif
</div>
