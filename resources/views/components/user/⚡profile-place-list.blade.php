<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\User;
use App\Models\Place;
use App\Services\Place\PlaceService;
use Illuminate\Support\Facades\Auth;
use App\Models\PlaceImage;

new class extends Component {
    use WithPagination;

    public $userId;

    protected $listeners = ['placeUpdated' => '$refresh'];

    public function mount(User $user)
    {
        $this->userId = $user->id;
    }

    public function deletePlace(PlaceService $places, $placeId)
    {
        $place = Place::where('id', $placeId)
            ->where('user_id', Auth::id())
            ->first();

        if ($place) {
            $places->delete($place);
            $this->dispatch('notify', ['type' => 'success', 'message' => __('1c64d84f-2f28-4f2d-9859-b47a49a5982e')]);
        }
    }

    public function with(): array
    {
        $places = Place::with(['primaryImage','category','province'])
            ->withCount('likes')
            ->withCount('comments')
            ->where('user_id', $this->userId)
            ->where('is_published', true)
            ->latest()
            ->paginate(6);

        return [
            'places' => $places
        ];
    }
}
?>

<div>
    <div class="relative">
        <div wire:loading.flex wire:target="gotoPage, nextPage, previousPage, deletePlace" class="absolute inset-0 z-30 items-start justify-center bg-paper/60 pt-20" role="status">
            <i class="fa-solid fa-spinner fa-spin text-2xl text-rose-500" aria-hidden="true"></i>
        </div>

    @if($places->isEmpty())
        <div class="flex flex-col items-center gap-3 rounded-3xl border-2 border-dashed border-paper-300 bg-white/60 px-6 py-14 text-center">
            <span class="relative block h-28 w-24 -rotate-3 bg-white p-2 pb-7 shadow-md" aria-hidden="true">
                <span class="ck-pin text-rose-500"></span>
                <span class="flex h-full w-full items-center justify-center border-2 border-dashed border-ink/15 text-ink/25"><i class="fa-regular fa-image text-2xl"></i></span>
            </span>
            <h3 class="font-display text-xl font-semibold text-ink">{{ __('7a14e286-0ef0-4421-a6f3-a11c0bb54ba7') }}</h3>
            <p class="max-w-xs text-sm text-ink/50">{{ __('f48cc8db-978d-46a9-874a-370062b31060') }}</p>
            @if(Auth::id() === $userId)
                <a href="{{ route('user.places.create') }}" class="ck-focus inline-flex items-center gap-2 rounded-full bg-rose-500 px-5 py-2.5 text-xs font-bold text-white transition hover:bg-rose-600">
                    <i class="fa-solid fa-camera-retro" aria-hidden="true"></i> {{ __('04218b97-c3c2-4004-805c-466ef2ff183c') }}
                </a>
            @endif
        </div>
    @else
        <ul class="grid grid-cols-1 gap-x-6 gap-y-9 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($places as $place)
                <li wire:key="place-{{ $place->id }}"
                    class="group relative bg-white p-2.5 pb-3 shadow-[0_14px_30px_-16px_rgba(20,33,61,0.45)] ring-1 ring-ink/5 transition hover:z-10 hover:rotate-0 {{ $loop->odd ? 'sm:-rotate-1' : 'sm:rotate-1' }}">
                    <span class="ck-pin {{ ['text-rose-500', 'text-stamp-teal', 'text-stamp-gold', 'text-sky-500'][$loop->index % 4] }}" aria-hidden="true"></span>
                    <div class="relative">
                        <a href="{{ route('place.detail', $place->slug) }}" class="relative block aspect-[4/3] overflow-hidden bg-paper-200" tabindex="-1" aria-hidden="true">
                            <span class="absolute inset-0 flex items-center justify-center text-ink/20"><i class="fa-regular fa-image text-3xl"></i></span>
                            @if($place->primaryImage)
                                <x-common.responsive-image :path="$place->primaryImage->image" sizes="(min-width: 1280px) 25vw, (min-width: 640px) 50vw, 100vw" onerror="this.remove()"
                                     class="relative h-full w-full object-cover transition-transform duration-500 group-hover:scale-105" />
                            @endif
                        </a>
                        @if($place->province)
                            <span class="pointer-events-none absolute left-2 top-2 rounded-full bg-ink/70 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-white backdrop-blur">
                                <i class="fa-solid fa-location-dot mr-0.5" aria-hidden="true"></i>{{ $place->province->name }}
                            </span>
                        @endif

                        @if(Auth::id() === $userId)
                            <div class="absolute right-2 top-2 z-20" x-data="{ open: false }" @keydown.escape="open = false; $refs.trigger.focus()">
                                <button type="button" x-ref="trigger" @click="open = !open" :aria-expanded="open.toString()" aria-haspopup="true"
                                        aria-label="{{ __('1090a32f-b9b7-494e-8528-1c758880098e', ['name' => $place->title]) }}"
                                        class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/90 text-ink shadow-sm backdrop-blur transition hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">
                                    <i class="fa-solid fa-ellipsis-vertical text-sm" aria-hidden="true"></i>
                                </button>
                                <div x-show="open" @click.outside="open = false" x-transition role="menu"
                                     class="absolute right-0 mt-1 w-40 overflow-hidden rounded-xl bg-white py-1 text-sm font-semibold shadow-xl ring-1 ring-ink/10" style="display: none;">
                                    <button type="button" role="menuitem" wire:click="$dispatch('openPlaceEditModal', { id: '{{ $place->id }}' })" @click="open = false"
                                            class="flex w-full items-center gap-2 px-3 py-2 text-left text-ink/80 hover:bg-paper-100 focus:bg-paper-100 focus:outline-none">
                                        <i class="fa-regular fa-pen-to-square text-ink/40" aria-hidden="true"></i> {{ __('9c33677a-c8cb-4aa9-8c61-a58c03d68666') }}
                                    </button>
                                    <button type="button" role="menuitem" wire:click="deletePlace('{{ $place->id }}')" wire:confirm="{{ __('a3cbb6c0-1b21-4709-b6f2-aa4a16214f79') }}"
                                            class="flex w-full items-center gap-2 px-3 py-2 text-left text-rose-600 hover:bg-rose-50 focus:bg-rose-50 focus:outline-none">
                                        <i class="fa-regular fa-trash-can" aria-hidden="true"></i> {{ __('f6c00d4e-e3a9-4fa9-b80f-0d36bc6b0486') }}
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="px-1.5 pt-3">
                        @if($place->category)
                            <span class="text-[10px] font-bold uppercase tracking-wider text-rose-500">{{ $place->category->icon }} {{ $place->category->name }}</span>
                        @endif
                        <h3 class="font-hand text-2xl leading-tight text-ink line-clamp-1">
                            <a href="{{ route('place.detail', $place->slug) }}" class="hover:text-rose-600 focus:outline-none focus-visible:underline">{{ $place->title }}</a>
                        </h3>
                        <p class="mt-1 text-xs leading-relaxed text-ink/55 line-clamp-2">{{ $place->description ?: __('465fea70-92ae-4814-877c-89c9cb4ef87e') }}</p>
                        <div class="ck-perforation my-3" aria-hidden="true"></div>
                        <div class="flex items-center gap-3 text-[11px] font-bold text-ink/45">
                            @php $liked = $place->isLikedBy(Auth::user()); @endphp
                            <span class="flex items-center gap-1 {{ $liked ? 'text-rose-500' : '' }}">
                                <i class="{{ $liked ? 'fa-solid' : 'fa-regular' }} fa-heart" aria-hidden="true"></i> {{ $place->likes_count }}
                            </span>
                            <span class="flex items-center gap-1"><i class="fa-regular fa-comment" aria-hidden="true"></i> {{ $place->comments_count }}</span>
                            <span class="ml-auto flex items-center gap-1 font-semibold"><i class="fa-regular fa-eye" aria-hidden="true"></i> {{ number_format($place->views ?? 0) }} {{ __('cd8b8c92-25e5-4a58-9e4a-9e4382489824') }}</span>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="mt-10">
            {{ $places->links('livewire.pagination.custom-pagination') }}
        </div>
    @endif
    </div>

    <livewire:common.place-edit-modal />
</div>
