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

<div class="p-4 lg:hidden">
    <div class="relative">
        <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
        <input type="text"
               placeholder="{{ __('c697dac3-7e99-4a1f-b194-ad08257b4384') }}"
               class="w-full bg-gray-100 border-none rounded-2xl py-3 pl-12 pr-4 focus:ring-2 focus:ring-rose-500"
               wire:model.live.debounce.500ms="search"
               @keydown.enter.prevent="$el.blur(); $wire.selectFirstResult()">
    </div>

    @if(!empty($search))
        <div class="mt-2 bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
            @php $results = $this->searchResults; @endphp

            @if($results['places']->isEmpty() && $results['itineraries']->isEmpty())
                <div class="p-4 text-center text-gray-500 italic">Không tìm thấy kết quả</div>
            @else
                @foreach($results['places'] as $place)
                    <a href="{{ route('place.detail', $place->slug) }}" class="flex items-center gap-3 p-4 border-b border-gray-50 active:bg-gray-100">
                        <i class="fa-solid fa-location-dot text-rose-400"></i>
                        <span class="text-gray-700 font-medium">{{ $place->title }}</span>
                    </a>
                @endforeach

                @foreach($results['itineraries'] as $itinerary)
                    <a href="{{ route('itinerary.detail', $itinerary->slug) }}" class="flex items-center gap-3 p-4 border-b border-gray-50 active:bg-gray-100">
                        <i class="fa-solid fa-map text-blue-400"></i>
                        <span class="text-gray-700 font-medium">{{ $itinerary->title }}</span>
                    </a>
                @endforeach
            @endif
        </div>
    @endif
</div>
