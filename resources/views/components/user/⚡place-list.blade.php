<?php

use Livewire\Component;
use App\Models\Place;
use App\Services\Place\PlaceService;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use Livewire\WithFileUploads;
use App\Models\PlaceImage;
use Livewire\Attributes\On;

new class extends Component {
    use WithPagination, WithFileUploads;

    protected $paginationTheme = 'tailwind';

    public $confirmingPlaceDeletion = false;
    public $placeIdBeingDeleted = null;

    public function with(): array
    {
        return [
            'places' => Place::where('user_id', Auth::id())
                ->with(['primaryImage', 'province', 'category'])
                ->latest()
                ->paginate(6),
        ];
    }

    #[On('placeUpdated')]
    public function refreshPlaces()
    {
    }

    public function deletePlace(PlaceService $places)
    {
        $places->delete(Place::where('user_id', Auth::id())->findOrFail($this->placeIdBeingDeleted));

        $this->confirmingPlaceDeletion = false;
        $this->placeIdBeingDeleted = null;

        $this->dispatch('notify', message: 'Đã xóa địa điểm thành công! 🗑️', type: 'success');
    }

    public function confirmDelete($id)
    {
        $this->placeIdBeingDeleted = $id;
        $this->confirmingPlaceDeletion = true;
    }

    public function closeModal()
    {
        $this->confirmingPlaceDeletion = false;
        $this->placeIdBeingDeleted = null;
    }
}; ?>

<div>
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="ck-heading text-2xl">{{ __('14ab1aae-be95-414b-a236-8e9a376e0c44') }}</h2>
            <p class="text-sm text-ink/50">{{ __('9896e365-af7d-4b15-b44c-4120107e54ce') }}</p>
        </div>
        <a href="{{ route('user.places.create') }}" class="ck-focus inline-flex items-center gap-2 rounded-full bg-rose-50 px-4 py-2 text-xs font-bold text-rose-600 transition hover:bg-rose-100">
            <i class="fa-solid fa-plus" aria-hidden="true"></i> {{ __('9193ef61-95fa-4440-96be-7f2bdf9eedbd') }}
        </a>
    </div>

    <div class="relative">
        <div wire:loading.flex wire:target="gotoPage, nextPage, previousPage, refreshPlaces" class="absolute inset-0 z-10 items-start justify-center bg-paper/60 pt-20" role="status">
            <i class="fa-solid fa-spinner fa-spin text-2xl text-rose-500" aria-hidden="true"></i>
        </div>

        @if($places->isNotEmpty())
            <ul class="grid grid-cols-1 gap-x-6 gap-y-8 sm:grid-cols-2">
                @foreach($places as $place)
                    <li wire:key="my-place-{{ $place->id }}"
                        class="group relative bg-white p-2.5 pb-3 shadow-[0_14px_30px_-16px_rgba(20,33,61,0.45)] ring-1 ring-ink/5 transition hover:rotate-0 {{ $loop->odd ? 'sm:-rotate-1' : 'sm:rotate-1' }}">
                        <span class="ck-pin {{ $place->is_published ? 'text-rose-500' : 'text-ink/40' }}" aria-hidden="true"></span>
                        <a href="{{ route('place.detail', $place->slug) }}" class="ck-focus relative block aspect-[4/3] overflow-hidden bg-paper-200" tabindex="-1" aria-hidden="true">
                            <span class="absolute inset-0 flex items-center justify-center text-ink/20"><i class="fa-regular fa-image text-3xl"></i></span>
                            @if($place->primaryImage)
                                <x-common.responsive-image :path="$place->primaryImage->image" sizes="(min-width: 1280px) 25vw, (min-width: 640px) 50vw, 100vw" onerror="this.remove()"
                                     class="relative h-full w-full object-cover transition-transform duration-700 group-hover:scale-105" />
                            @endif
                        </a>
                        <div class="pointer-events-none absolute left-4 top-4 flex flex-wrap gap-1.5">
                            <span class="rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider shadow-sm {{ $place->is_published ? 'bg-emerald-500 text-white' : 'bg-white text-ink/60' }}">
                                {{ $place->is_published ? __('a171bf68-55e3-403d-afe6-84779a807e78') : __('4655d04c-237b-4fa3-8617-53aa415c90d7') }}
                            </span>
                            @if($place->category)
                                <span class="rounded-full bg-white/90 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-ink shadow-sm">{{ $place->category->name }}</span>
                            @endif
                        </div>

                        <div class="px-1.5 pt-3">
                            <h3 class="font-hand text-2xl leading-tight text-ink line-clamp-1">
                                <a href="{{ route('place.detail', $place->slug) }}" class="hover:text-rose-600 focus:outline-none focus-visible:underline">{{ $place->title }}</a>
                            </h3>
                            <p class="mt-0.5 flex items-center gap-1 text-[11px] font-semibold uppercase tracking-wider text-ink/40">
                                <i class="fa-solid fa-location-dot text-rose-400" aria-hidden="true"></i>
                                {{ $place->province->name ?? __('ebbc6619-e139-418e-9c69-e7a52932b009') }}
                                <span aria-hidden="true">·</span>
                                <span class="normal-case tracking-normal">{{ $place->created_at->format('d/m/Y') }}</span>
                            </p>
                            <div class="ck-perforation my-3" aria-hidden="true"></div>
                            <div class="flex items-center gap-2">
                                <button type="button" wire:click="$dispatch('openPlaceEditModal', { id: '{{ $place->id }}' })"
                                    class="ck-focus inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-ink px-4 py-2.5 text-xs font-bold text-white transition hover:bg-ink-700">
                                    <i class="fa-solid fa-pen" aria-hidden="true"></i> {{ __('4a89c22c-3fa0-4b78-9953-db3b0468297d') }}
                                </button>
                                <button type="button" wire:click="confirmDelete('{{ $place->id }}')"
                                    aria-label="{{ __('2ebcdeb5-005c-4f59-ae7b-872a74b2b0d2') }}: {{ $place->title }}" title="{{ __('2ebcdeb5-005c-4f59-ae7b-872a74b2b0d2') }}"
                                    class="ck-focus flex h-10 w-10 items-center justify-center rounded-xl bg-rose-50 text-rose-500 transition hover:bg-rose-500 hover:text-white">
                                    <i class="fa-regular fa-trash-can text-sm" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="mt-10">
                {{ $places->links('livewire.pagination.custom-pagination') }}
            </div>
        @else
            <div class="flex flex-col items-center gap-4 rounded-3xl border-2 border-dashed border-paper-300 bg-white/60 px-6 py-14 text-center">
                <span class="relative block h-28 w-24 -rotate-3 bg-white p-2 pb-7 shadow-md" aria-hidden="true">
                    <span class="ck-pin text-rose-500"></span>
                    <span class="flex h-full w-full items-center justify-center border-2 border-dashed border-ink/15 text-ink/25"><i class="fa-regular fa-image text-2xl"></i></span>
                </span>
                <p class="text-sm font-medium text-ink/60">{{ __('d1728101-a50c-4eca-ae76-01cdbf1a2a0c') }}</p>
                <a href="{{ route('user.places.create') }}" class="ck-focus inline-flex items-center gap-2 rounded-full bg-rose-500 px-5 py-2.5 text-xs font-bold text-white transition hover:bg-rose-600">
                    <i class="fa-solid fa-camera-retro" aria-hidden="true"></i> {{ __('9475ce58-e8af-4e60-a416-acb9f0d06c82') }}
                </a>
            </div>
        @endif
    </div>

    @if($confirmingPlaceDeletion)
        <div class="fixed inset-0 z-[60] flex items-center justify-center bg-ink/60 p-4 backdrop-blur-sm"
             role="alertdialog" aria-modal="true" aria-labelledby="del-title" aria-describedby="del-desc"
             x-data x-init="$nextTick(() => $refs.keep.focus())" @keydown.escape.window="$wire.closeModal()">
            <div class="w-full max-w-sm overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-ink/5" @click.outside="$wire.closeModal()">
                <div class="px-7 pb-5 pt-8 text-center">
                    <span class="ck-postmark mx-auto mb-4 h-20 w-20 border-rose-400 text-rose-500" aria-hidden="true">
                        <i class="fa-regular fa-trash-can text-2xl"></i>
                    </span>
                    <h3 id="del-title" class="font-display text-2xl font-semibold text-ink">{{ __('d195356a-d68c-46c9-ae8f-d0eae2277be9') }}</h3>
                    <p id="del-desc" class="mt-2 text-sm leading-relaxed text-ink/60">{{ __('d32a6027-c1e6-448a-949e-4491d4698e67') }}</p>
                </div>
                <div class="flex gap-2 bg-paper-50 p-4">
                    <button type="button" x-ref="keep" wire:click="closeModal"
                        class="ck-focus flex-1 rounded-2xl bg-white py-3 text-sm font-bold text-ink ring-1 ring-ink/10 transition hover:bg-paper-100">
                        {{ __('cd8e3f2c-e278-463f-b560-c536633f779b') }}
                    </button>
                    <button type="button" wire:click="deletePlace" wire:loading.attr="disabled" wire:target="deletePlace"
                        class="ck-focus flex flex-1 items-center justify-center gap-2 rounded-2xl bg-rose-500 py-3 text-sm font-bold text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600 disabled:opacity-70">
                        <i wire:loading wire:target="deletePlace" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                        {{ __('3a61eca7-ed21-43a0-a637-2319a3b0bd98') }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    <livewire:common.place-edit-modal />
</div>
