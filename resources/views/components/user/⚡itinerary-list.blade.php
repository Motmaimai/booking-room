<?php

namespace App\Livewire\User;

use Livewire\Component;
use App\Models\Itinerary;
use App\Services\Itinerary\ItineraryService;
use Illuminate\Support\Facades\Auth;
use Livewire\WithPagination;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithPagination, WithFileUploads;

    public $confirmingItineraryDeletion = false;
    public $itineraryIdBeingDeleted = null;

    public function confirmDelete($id)
    {
        $this->itineraryIdBeingDeleted = $id;
        $this->confirmingItineraryDeletion = true;
    }

    public function deleteItinerary(ItineraryService $itineraries)
    {
        $itineraries->delete(Itinerary::where('user_id', Auth::id())->findOrFail($this->itineraryIdBeingDeleted));

        $this->confirmingItineraryDeletion = false;
        $this->itineraryIdBeingDeleted = null;

        $this->dispatch('notify', message: 'Đã xóa lịch trình thành công! 🗑️', type: 'success');
    }

    public function closeModal()
    {
        $this->confirmingItineraryDeletion = false;
        $this->itineraryIdBeingDeleted = null;
    }

    public function with(): array
    {
        $itineraries = Itinerary::where('user_id', Auth::id())
            ->latest()
            ->paginate(6);

        return [
            'itineraries' => $itineraries,
        ];
    }
}
?>

<div>
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="ck-heading text-2xl">{{ __('d7fc76df-1674-4b9d-93d0-b50fcbf4f89d') }}</h2>
            <p class="text-sm text-ink/50">{{ __('253a6c81-f5d0-441b-9eb2-e9afc04244cb') }}</p>
        </div>
        <a href="{{ route('user.itinerary.create') }}" class="ck-focus inline-flex items-center gap-2 rounded-full bg-ink px-4 py-2 text-xs font-bold text-white transition hover:bg-ink-700">
            <i class="fa-solid fa-plus" aria-hidden="true"></i> {{ __('90485abc-fce3-4232-938e-6e12eb7ecabe') }}
        </a>
    </div>

    <div class="relative">
        <div wire:loading.flex wire:target="gotoPage, nextPage, previousPage" class="absolute inset-0 z-10 items-start justify-center bg-paper/60 pt-20" role="status">
            <i class="fa-solid fa-spinner fa-spin text-2xl text-rose-500" aria-hidden="true"></i>
        </div>

        @if($itineraries->isNotEmpty())
            <ul class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                @foreach($itineraries as $item)
                    <li wire:key="my-itin-{{ $item->id }}"
                        class="group relative flex flex-col overflow-hidden rounded-r-[1.5rem] rounded-l-lg bg-white pl-5 shadow-[0_14px_30px_-16px_rgba(20,33,61,0.45)] ring-1 ring-ink/5 transition hover:-translate-y-0.5">
                        <span class="ck-spiral absolute inset-y-0 left-0 w-5" aria-hidden="true"></span>
                        <a href="{{ route('itinerary.detail', $item->slug) }}" class="relative block aspect-[16/9] overflow-hidden bg-paper-200" tabindex="-1" aria-hidden="true">
                            <span class="absolute inset-0 flex items-center justify-center text-ink/20"><i class="fa-solid fa-map-location-dot text-3xl"></i></span>
                            @if($item->thumbnail)
                                <x-common.responsive-image :path="$item->thumbnail" sizes="(min-width: 1280px) 25vw, (min-width: 640px) 50vw, 100vw" onerror="this.remove()"
                                     class="relative h-full w-full object-cover transition-transform duration-500 group-hover:scale-105" />
                            @endif
                        </a>
                        <div class="relative -mt-5 ml-3 w-fit -rotate-3 rounded-lg bg-white px-3 py-1 pl-6 shadow-md ring-1 ring-ink/10">
                            <span class="absolute left-2 top-1/2 h-2 w-2 -translate-y-1/2 rounded-full bg-paper ring-1 ring-ink/20" aria-hidden="true"></span>
                            <span class="font-display text-lg font-semibold leading-none text-ink">{{ $item->total_days }}</span>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-ink/50">{{ __('553d899f-0160-4220-ad83-d572b4bc5eab') }}</span>
                        </div>
                        <div class="ck-ruled flex flex-1 flex-col px-4 pb-4 pt-2">
                            <h3 class="font-hand text-2xl leading-tight text-ink line-clamp-1">
                                <a href="{{ route('itinerary.detail', $item->slug) }}" class="hover:text-rose-600 focus:outline-none focus-visible:underline">{{ $item->title }}</a>
                            </h3>
                            @if($item->description)
                                <p class="mt-1 text-xs leading-relaxed text-ink/55 line-clamp-2">{{ $item->description }}</p>
                            @endif
                            <p class="mt-2 text-[11px] text-ink/40">{{ $item->created_at->format('d/m/Y') }}</p>
                            <div class="mt-auto flex items-center gap-2 pt-3">
                                <button type="button" wire:click="$dispatch('openItineraryEditModal', { id: '{{ $item->id }}' })"
                                    class="ck-focus inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-ink px-4 py-2.5 text-xs font-bold text-white transition hover:bg-ink-700">
                                    <i class="fa-solid fa-pen" aria-hidden="true"></i> {{ __('4a89c22c-3fa0-4b78-9953-db3b0468297d') }}
                                </button>
                                <button type="button" wire:click="confirmDelete('{{ $item->id }}')"
                                    aria-label="{{ __('2ebcdeb5-005c-4f59-ae7b-872a74b2b0d2') }}: {{ $item->title }}" title="{{ __('2ebcdeb5-005c-4f59-ae7b-872a74b2b0d2') }}"
                                    class="ck-focus flex h-10 w-10 items-center justify-center rounded-xl bg-rose-50 text-rose-500 transition hover:bg-rose-500 hover:text-white">
                                    <i class="fa-regular fa-trash-can text-sm" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="mt-10">
                {{ $itineraries->links('livewire.pagination.custom-pagination') }}
            </div>
        @else
            <div class="flex flex-col items-center gap-4 rounded-3xl border-2 border-dashed border-paper-300 bg-white/60 px-6 py-14 text-center">
                <span class="relative block h-28 w-24 -rotate-3 overflow-hidden rounded-r-lg bg-white pl-3 shadow-md" aria-hidden="true">
                    <span class="ck-spiral absolute inset-y-0 left-0 w-3"></span>
                    <span class="ck-ruled block h-full w-full"></span>
                </span>
                <p class="text-sm font-medium text-ink/60">{{ __('fd2d3ee5-7f63-4481-8f2d-b787feb5840a') }}</p>
                <a href="{{ route('user.itinerary.create') }}" class="ck-focus inline-flex items-center gap-2 rounded-full bg-ink px-5 py-2.5 text-xs font-bold text-white transition hover:bg-ink-700">
                    <i class="fa-solid fa-pen-nib" aria-hidden="true"></i> {{ __('56048d8c-cc33-4430-923b-4807a1dffc4d') }}
                </a>
            </div>
        @endif
    </div>

    @if($confirmingItineraryDeletion)
        <div class="fixed inset-0 z-[60] flex items-center justify-center bg-ink/60 p-4 backdrop-blur-sm"
             role="alertdialog" aria-modal="true" aria-labelledby="del-title" aria-describedby="del-desc"
             x-data x-init="$nextTick(() => $refs.keep.focus())" @keydown.escape.window="$wire.closeModal()">
            <div class="w-full max-w-sm overflow-hidden rounded-3xl bg-white shadow-2xl ring-1 ring-ink/5" @click.outside="$wire.closeModal()">
                <div class="px-7 pb-5 pt-8 text-center">
                    <span class="ck-postmark mx-auto mb-4 h-20 w-20 border-rose-400 text-rose-500" aria-hidden="true">
                        <i class="fa-regular fa-trash-can text-2xl"></i>
                    </span>
                    <h3 id="del-title" class="font-display text-2xl font-semibold text-ink">{{ __('d195356a-d68c-46c9-ae8f-d0eae2277be9') }}</h3>
                    <p id="del-desc" class="mt-2 text-sm leading-relaxed text-ink/60">{{ __('5ea1fbfb-d260-4137-9d60-6b27601995d0') }}</p>
                </div>
                <div class="flex gap-2 bg-paper-50 p-4">
                    <button type="button" x-ref="keep" wire:click="closeModal"
                        class="ck-focus flex-1 rounded-2xl bg-white py-3 text-sm font-bold text-ink ring-1 ring-ink/10 transition hover:bg-paper-100">
                        {{ __('cd8e3f2c-e278-463f-b560-c536633f779b') }}
                    </button>
                    <button type="button" wire:click="deleteItinerary" wire:loading.attr="disabled" wire:target="deleteItinerary"
                        class="ck-focus flex flex-1 items-center justify-center gap-2 rounded-2xl bg-rose-500 py-3 text-sm font-bold text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600 disabled:opacity-70">
                        <i wire:loading wire:target="deleteItinerary" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                        {{ __('3a61eca7-ed21-43a0-a637-2319a3b0bd98') }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    <livewire:common.itinerary-edit-modal />
</div>
