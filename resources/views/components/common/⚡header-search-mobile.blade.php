<?php
use Livewire\Component;
use App\Models\Place;
use App\Models\Itinerary;

new class extends Component {
    public $search = '';

    public function getSearchResultsProperty() {
        if (empty($this->search)) return ['places' => [], 'itineraries' => []];

        $places = Place::where('is_published', true)
            ->where('title', 'like', '%' . $this->search . '%')
            ->limit(5)
            ->get();

        $itineraries = Itinerary::where('is_published', true)
            ->where('title', 'like', '%' . $this->search . '%')
            ->limit(5)
            ->get();

        return ['places' => $places, 'itineraries' => $itineraries];
    }
}; ?>

<div class="px-4 pb-4 pt-4">
    <div class="relative">
        <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-ink/30" aria-hidden="true"></i>
        <label for="mobile-search" class="sr-only">{{ __('c697dac3-7e99-4a1f-b194-ad08257b4384') }}</label>
        <input id="mobile-search" type="search" autocomplete="off"
               placeholder="{{ __('c697dac3-7e99-4a1f-b194-ad08257b4384') }}"
               class="w-full rounded-2xl border-paper-300 bg-white py-3 pl-11 pr-4 text-sm text-ink placeholder:text-ink/30 focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10"
               wire:model.live.debounce.500ms="search"
               x-on:keydown.enter.prevent="$el.closest('div').parentElement.querySelector('[data-search-result]')?.click()">
    </div>

    @if(!empty($search))
        @php $results = $this->searchResults; @endphp
        <div class="mt-2 overflow-hidden rounded-2xl bg-white ring-1 ring-paper-300" aria-live="polite">
            @if($results['places']->isEmpty() && $results['itineraries']->isEmpty())
                <p class="px-4 py-4 text-center text-sm text-ink/50">{{ __('6ba3594c-5a0d-482a-a336-5202a03d02e8') }} “{{ $search }}”</p>
            @else
                @foreach($results['places'] as $place)
                    <a href="{{ route('place.detail', $place->slug) }}" data-search-result class="ck-focus flex items-center gap-3 border-b border-dashed border-paper-300 px-4 py-3 last:border-0 active:bg-paper-50">
                        <i class="fa-solid fa-camera-retro text-xs text-rose-500" aria-hidden="true"></i>
                        <span class="truncate text-sm font-semibold text-ink">{{ $place->title }}</span>
                    </a>
                @endforeach
                @foreach($results['itineraries'] as $itinerary)
                    <a href="{{ route('itinerary.detail', $itinerary->slug) }}" data-search-result class="ck-focus flex items-center gap-3 border-b border-dashed border-paper-300 px-4 py-3 last:border-0 active:bg-paper-50">
                        <i class="fa-solid fa-route text-xs text-stamp-teal" aria-hidden="true"></i>
                        <span class="truncate text-sm font-semibold text-ink">{{ $itinerary->title }}</span>
                    </a>
                @endforeach
            @endif
        </div>
    @endif
</div>
