<?php

use Livewire\Component;
use App\Models\Place;
use App\Models\Hotel;
use App\Models\Itinerary;

new class extends Component
{
    public $search = '';

    public function getSearchResultsProperty()
    {
        if (empty($this->search)) return ['places' => [], 'itineraries' => []];

        $places = Place::where('is_published', true)
            ->where('title', 'like', '%' . $this->search . '%')
            ->limit(5)
            ->get();

        $itineraries = Itinerary::where('is_published', true)
            ->where('title', 'like', '%' . $this->search . '%')
            ->limit(5)
            ->get();

        $hotels = Hotel::where('is_active', true)
            ->where('name', 'like', '%' . $this->search . '%')
            ->limit(5)
            ->get();

        return ['places' => $places, 'itineraries' => $itineraries, 'hotels' => $hotels];
    }
}; ?>

{{-- Hộp tìm kiếm toàn trang: mở bằng sự kiện "open-search" từ header --}}
<div x-data="{
        openSearch: false,
        move(el, d) {
            const list = [...this.$root.querySelectorAll('[data-search-result]')];
            (list[list.indexOf(el) + d] ?? (d < 0 ? document.getElementById('global-search') : null))?.focus();
        }
     }"
     x-on:open-search.window="openSearch = true"
     x-on:keydown.escape.window="openSearch = false">

    <div x-show="openSearch" style="display: none;"
         x-transition.opacity
         class="fixed inset-0 z-[100] flex items-start justify-center bg-ink/50 px-4 pt-16 backdrop-blur-sm md:pt-24"
         role="dialog" aria-modal="true" aria-label="{{ __('245a2931-7946-4658-acd9-95d0b4f387e6') }}">

        <div x-on:click.outside="openSearch = false" x-show="openSearch" x-transition
            class="ck-paper w-full max-w-2xl overflow-hidden rounded-[1.75rem] shadow-2xl ring-1 ring-ink/10">
            <div class="flex items-center gap-3 border-b border-dashed border-paper-300 bg-white px-5 py-4">
                <i class="fa-solid fa-magnifying-glass text-rose-500" aria-hidden="true"></i>
                <label for="global-search" class="sr-only">{{ __('245a2931-7946-4658-acd9-95d0b4f387e6') }}</label>
                <input id="global-search" type="search" autocomplete="off"
                    placeholder="{{ __('8b2c9f56-f22a-4ac0-810e-942b4906c0a3') }}"
                    class="w-full border-none bg-transparent p-0 text-lg font-medium text-ink placeholder:text-ink/30 focus:ring-0"
                    wire:model.live.debounce.300ms="search"
                    x-init="$watch('openSearch', value => value && $nextTick(() => $el.focus()))"
                    x-on:keydown.enter.prevent="$root.querySelector('[data-search-result]')?.click()"
                    x-on:keydown.arrow-down.prevent="$root.querySelector('[data-search-result]')?.focus()">
                <span wire:loading wire:target="search" aria-hidden="true"><i class="fa-solid fa-circle-notch animate-spin text-ink/30"></i></span>
                <button type="button" x-on:click="openSearch = false" aria-label="{{ __('d794d686-c98a-4c88-824d-da0d1ca5cb0f') }}"
                    class="ck-focus flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-paper-100 text-ink/50 transition hover:bg-rose-500 hover:text-white">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            <div class="custom-scrollbar max-h-[60vh] overflow-y-auto p-3" aria-live="polite">
                @if(!empty($search))
                    @php
                        $results = $this->searchResults;
                        $groups = [
                            ['items' => $results['places'] ?? collect(), 'label' => __('9fa450f3-2177-4803-990a-33e7460555bb'), 'icon' => 'fa-camera-retro', 'tone' => 'bg-rose-50 text-rose-500', 'route' => 'place.detail', 'field' => 'title'],
                            ['items' => $results['itineraries'] ?? collect(), 'label' => __('bb1ba681-c5cb-48ab-b023-242c245a0e34'), 'icon' => 'fa-route', 'tone' => 'bg-teal-50 text-stamp-teal', 'route' => 'itinerary.detail', 'field' => 'title'],
                            ['items' => $results['hotels'] ?? collect(), 'label' => __('dbfb04eb-a903-4822-aca1-fdcb71452a85'), 'icon' => 'fa-bed', 'tone' => 'bg-amber-50 text-amber-600', 'route' => 'hotel.detail', 'field' => 'name'],
                        ];
                        $hasAny = collect($groups)->contains(fn ($g) => $g['items']->isNotEmpty());
                    @endphp

                    @if(!$hasAny)
                        <div class="flex flex-col items-center gap-2 px-6 py-10 text-center">
                            <i class="fa-regular fa-compass text-3xl text-ink/20" aria-hidden="true"></i>
                            <p class="text-sm text-ink/60">{{ __('6ba3594c-5a0d-482a-a336-5202a03d02e8') }} “<span class="font-semibold text-ink">{{ $search }}</span>”</p>
                        </div>
                    @else
                        @foreach($groups as $group)
                            @if($group['items']->isNotEmpty())
                                <p class="px-3 pb-1 pt-3 text-[10px] font-bold uppercase tracking-[0.18em] text-ink/40">{{ $group['label'] }}</p>
                                <ul>
                                    @foreach($group['items'] as $item)
                                        <li>
                                            <a href="{{ route($group['route'], $item->slug) }}" data-search-result
                                                x-on:keydown.arrow-down.prevent="move($el, 1)"
                                                x-on:keydown.arrow-up.prevent="move($el, -1)"
                                                class="ck-focus flex items-center gap-3 rounded-2xl px-3 py-2.5 transition hover:bg-white focus:bg-white">
                                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $group['tone'] }}" aria-hidden="true"><i class="fa-solid {{ $group['icon'] }} text-xs"></i></span>
                                                <span class="truncate text-sm font-semibold text-ink">{{ $item->{$group['field']} }}</span>
                                                <i class="fa-solid fa-arrow-right ml-auto text-[10px] text-ink/25" aria-hidden="true"></i>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        @endforeach
                    @endif
                @else
                    <div class="flex flex-col items-center gap-2 px-6 py-10 text-center">
                        <span class="ck-postmark flex h-16 w-16 border-rose-300 text-rose-400" aria-hidden="true"><i class="fa-solid fa-map-location-dot"></i></span>
                        <p class="font-hand text-2xl text-ink/60">{{ __('2acc244c-a992-4add-8587-ba2b95f9bf86') }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
