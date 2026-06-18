<?php
use Livewire\Component;

new class extends Component {
    public $search = '';

    public function getProvincesProperty() {
        $allProvinces = config('locations.vne_provinces', []);
        if (empty($this->search)) return [];
        return array_filter($allProvinces, function($name) {
            return str_contains(mb_strtolower($name), mb_strtolower($this->search));
        });
    }

    public function selectProvince($key) {
        return redirect()->route('place.index', ['province' => $key]);
    }

    public function selectFirstResult() {
        $results = $this->provinces;
        if (!empty($results)) {
            $firstKey = array_key_first($results);
            return $this->selectProvince($firstKey);
        }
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
            @forelse($this->provinces as $key => $name)
                <button wire:click="selectProvince('{{ $key }}')"
                        class="w-full flex items-center gap-3 p-4 border-b border-gray-50 active:bg-gray-100 text-left">
                    <i class="fa-solid fa-location-dot text-gray-400"></i>
                    <span class="text-gray-700 font-medium">{{ __($name) }}</span>
                </button>
            @empty
                <div class="p-4 text-center text-gray-500 italic">{{ __('1384e031-f0de-4577-a30c-60fbee02019e') }}</div>
            @endforelse
        </div>
    @endif
</div>
