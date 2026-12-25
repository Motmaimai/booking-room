<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\User;
use App\Models\Itinerary;
use App\Services\Itinerary\ItineraryService;
use Illuminate\Support\Facades\Auth;

new class extends Component {
    use WithPagination;

    public $userId;

    protected $listeners = ['itineraryUpdated' => '$refresh'];

    public function mount(User $user)
    {
        $this->userId = $user->id;
    }

    public function deleteItinerary(ItineraryService $itineraries, $id)
    {
        $itinerary = Itinerary::where('id', $id)
            ->where('user_id', Auth::id())
            ->first();

        if ($itinerary) {
            $itineraries->delete($itinerary);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Đã xóa lịch trình thành công!']);
        }
    }

    public function openEditModal($id)
    {
        $this->dispatch('openItineraryEditModal', id: $id);
    }

    public function with(): array
    {
        $itineraries = Itinerary::with(['days'])
            ->withCount('comments')
            ->where('user_id', $this->userId)
            ->where('is_published', true)
            ->latest()
            ->paginate(6);

        return [
            'itineraries' => $itineraries
        ];
    }
}
?>

<div>
    <div class="relative">
        <div wire:loading.flex wire:target="gotoPage, nextPage, previousPage, deleteItinerary" class="absolute inset-0 z-30 items-start justify-center bg-paper/60 pt-20" role="status">
            <i class="fa-solid fa-spinner fa-spin text-2xl text-rose-500" aria-hidden="true"></i>
        </div>

    @if($itineraries->isEmpty())
        <div class="flex flex-col items-center gap-3 rounded-3xl border-2 border-dashed border-paper-300 bg-white/60 px-6 py-14 text-center">
            <span class="relative block h-28 w-24 -rotate-3 overflow-hidden rounded-r-lg bg-white pl-3 shadow-md" aria-hidden="true">
                <span class="ck-spiral absolute inset-y-0 left-0 w-3"></span>
                <span class="ck-ruled block h-full w-full"></span>
            </span>
            <h3 class="font-display text-xl font-semibold text-ink">{{ __('4cb60a2d-76a4-49ca-a59f-be880fb1f433') }}</h3>
            <p class="max-w-xs text-sm text-ink/50">{{ __('89b54f3d-5c31-4b81-a240-df5cc933b3df') }}</p>
            @if(Auth::id() === $userId)
                <a href="{{ route('user.itinerary.create') }}" class="ck-focus inline-flex items-center gap-2 rounded-full bg-ink px-5 py-2.5 text-xs font-bold text-white transition hover:bg-ink-700">
                    <i class="fa-solid fa-pen-nib" aria-hidden="true"></i> {{ __('422c50e7-2e55-4280-ad87-e350ec32a897') }}
                </a>
            @endif
        </div>
    @else
        <ul class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($itineraries as $itinerary)
                <li wire:key="itinerary-{{ $itinerary->id }}"
                    class="group relative flex flex-col overflow-visible rounded-r-[1.5rem] rounded-l-lg bg-white pl-5 shadow-[0_14px_30px_-16px_rgba(20,33,61,0.45)] ring-1 ring-ink/5 transition hover:-translate-y-0.5">
                    <span class="ck-spiral absolute inset-y-0 left-0 w-5 rounded-l-lg" aria-hidden="true"></span>
                    <div class="relative">
                        <a href="{{ route('itinerary.detail', $itinerary->slug) }}" class="relative block aspect-[16/9] overflow-hidden rounded-tr-[1.5rem] bg-paper-200" tabindex="-1" aria-hidden="true">
                            <span class="absolute inset-0 flex items-center justify-center text-ink/20"><i class="fa-solid fa-map-location-dot text-3xl"></i></span>
                            @if($itinerary->thumbnail)
                                <x-common.responsive-image :path="$itinerary->thumbnail" sizes="(min-width: 1280px) 25vw, (min-width: 640px) 50vw, 100vw" onerror="this.remove()"
                                     class="relative h-full w-full object-cover transition-transform duration-500 group-hover:scale-105" />
                            @endif
                        </a>

                        @if(Auth::id() === $userId)
                            <div class="absolute right-3 top-3 z-20" x-data="{ open: false }" @keydown.escape="open = false; $refs.trigger.focus()">
                                <button type="button" x-ref="trigger" @click="open = !open" :aria-expanded="open.toString()" aria-haspopup="true"
                                        aria-label="{{ __('1090a32f-b9b7-494e-8528-1c758880098e', ['name' => $itinerary->title]) }}"
                                        class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/90 text-ink shadow-sm backdrop-blur transition hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">
                                    <i class="fa-solid fa-ellipsis-vertical text-sm" aria-hidden="true"></i>
                                </button>
                                <div x-show="open" @click.outside="open = false" x-transition role="menu"
                                     class="absolute right-0 mt-1 w-40 overflow-hidden rounded-xl bg-white py-1 text-sm font-semibold shadow-xl ring-1 ring-ink/10" style="display: none;">
                                    <button type="button" role="menuitem" wire:click="$dispatch('openItineraryEditModal', { id: '{{ $itinerary->id }}' })" @click="open = false"
                                            class="flex w-full items-center gap-2 px-3 py-2 text-left text-ink/80 hover:bg-paper-100 focus:bg-paper-100 focus:outline-none">
                                        <i class="fa-regular fa-pen-to-square text-ink/40" aria-hidden="true"></i> {{ __('9c33677a-c8cb-4aa9-8c61-a58c03d68666') }}
                                    </button>
                                    <button type="button" role="menuitem" wire:click="deleteItinerary('{{ $itinerary->id }}')" wire:confirm="{{ __('fe790187-9ecf-47c9-be98-a249b3808558') }}"
                                            class="flex w-full items-center gap-2 px-3 py-2 text-left text-rose-600 hover:bg-rose-50 focus:bg-rose-50 focus:outline-none">
                                        <i class="fa-regular fa-trash-can" aria-hidden="true"></i> {{ __('f6c00d4e-e3a9-4fa9-b80f-0d36bc6b0486') }}
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>
                    <div class="relative -mt-5 ml-3 w-fit -rotate-3 rounded-lg bg-white px-3 py-1 pl-6 shadow-md ring-1 ring-ink/10">
                        <span class="absolute left-2 top-1/2 h-2 w-2 -translate-y-1/2 rounded-full bg-paper ring-1 ring-ink/20" aria-hidden="true"></span>
                        <span class="font-display text-lg font-semibold leading-none text-ink">{{ $itinerary->days->count() }}</span>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-ink/50">{{ __('58908980-868f-46b6-acdf-8c2404435271') }}</span>
                    </div>
                    <div class="ck-ruled flex flex-1 flex-col rounded-br-[1.5rem] px-4 pb-4 pt-2">
                        <h3 class="font-hand text-2xl leading-tight text-ink line-clamp-2">
                            <a href="{{ route('itinerary.detail', $itinerary->slug) }}" class="hover:text-rose-600 focus:outline-none focus-visible:underline">{{ $itinerary->title }}</a>
                        </h3>
                        @if($itinerary->days->isNotEmpty())
                            <ol class="mt-2 space-y-1">
                                @foreach($itinerary->days->take(2) as $day)
                                    <li class="flex items-baseline gap-2 text-xs">
                                        <span class="shrink-0 rounded bg-rose-50 px-1.5 py-0.5 text-[10px] font-bold text-rose-600">{{ __('08301fde-d60e-40bd-82cd-b56f37ba6f8c') }} {{ $day->day_number }}</span>
                                        <span class="truncate font-medium text-ink/70">{{ $day->title ?: '—' }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        @else
                            <p class="mt-1 text-xs text-ink/55 line-clamp-2">{{ $itinerary->description ?: __('d628d791-42d2-4a16-b8ef-3b4cfcfcd0eb') }}</p>
                        @endif
                        <p class="mt-auto pt-3 text-[11px] font-bold text-ink/45">
                            <i class="fa-regular fa-comment-dots mr-1" aria-hidden="true"></i>{{ $itinerary->comments_count }} {{ __('7ec036d1-a90a-428b-8aa4-e687486747ae') }}
                        </p>
                    </div>
                </li>
            @endforeach
        </ul>

        @if($itineraries->hasPages())
            <div class="mt-10">
                {{ $itineraries->links('livewire.pagination.custom-pagination') }}
            </div>
        @endif
    @endif
    </div>

    <livewire:common.itinerary-edit-modal />
</div>
