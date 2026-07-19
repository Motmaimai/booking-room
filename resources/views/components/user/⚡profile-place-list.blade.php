<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\User;
use App\Models\Place;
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

    public function deletePlace($placeId)
    {
        $place = Place::where('id', $placeId)
            ->where('user_id', Auth::id())
            ->first();

        if ($place) {
            $place->images()->delete();
            $place->delete();

            $this->dispatch('notify', ['type' => 'success', 'message' => __('1c64d84f-2f28-4f2d-9859-b47a49a5982e')]);
        }
    }

    public function with(): array
    {
        $places = Place::with(['primaryImage'])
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
    @if($places->isEmpty())
        <div class="text-center py-16 bg-white rounded-3xl border border-gray-100 shadow-sm px-4">
            <div class="text-4xl mb-3">🎒</div>
            <h3 class="text-base font-black text-gray-800 uppercase tracking-wide">{{ __('7a14e286-0ef0-4421-a6f3-a11c0bb54ba7') }}</h3>
            <p class="text-xs text-gray-400 mt-1 max-w-xs mx-auto">{{ __('f48cc8db-978d-46a9-874a-370062b31060') }}</p>
            @if(Auth::id() === $userId)
                <a href="{{ route('user.places.create') }}" class="mt-4 inline-flex items-center gap-2 px-4 py-2 bg-rose-500 hover:bg-rose-600 text-white text-xs font-bold uppercase tracking-wider rounded-xl shadow-lg shadow-rose-200 transition-all">
                    <i class="fa-solid fa-camera"></i> {{ __('04218b97-c3c2-4004-805c-466ef2ff183c') }}
                </a>
            @endif
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($places as $place)
                <div class="group bg-white rounded-3xl border border-gray-100 shadow-sm hover:shadow-xl hover:border-rose-100 transition-all duration-300 flex flex-col overflow-hidden relative" wire:key="place-{{ $place->id }}">

                    <div class="h-48 w-full bg-gray-100 relative overflow-hidden shrink-0">
                        <img src="{{ asset('storage/' . $place->primaryImage->image) }}"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                             alt="{{ $place->title }}">

                        <div class="absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-transparent"></div>

                        @if($place->city)
                            <span class="absolute top-3 left-3 px-2.5 py-1 bg-black/60 backdrop-blur-md text-white text-[10px] font-black uppercase tracking-widest rounded-lg">
                                📍 {{ __(config('locations.vne_provinces.' . $place->city, $place->city)) }}
                            </span>
                        @endif

                        @if(Auth::id() === $userId)
                            <div class="absolute top-3 right-3" x-data="{ open: false }">
                                <button @click="open = !open" class="w-7 h-7 bg-white/90 backdrop-blur-md rounded-lg flex items-center justify-center text-gray-700 shadow-sm hover:bg-white transition-all">
                                    <i class="fa-solid fa-ellipsis-vertical text-xs"></i>
                                </button>
                                <div x-show="open" @click.away="open = false" class="absolute right-0 mt-1 w-32 bg-white rounded-xl shadow-xl border border-gray-100 py-1 z-20 text-xs font-semibold" style="display: none;">
                                    <button
                                        wire:click="$dispatch('openPlaceEditModal', { id: '{{ $place->id }}' })"
                                        class="flex items-center gap-2 px-3 py-2 text-gray-700 hover:bg-gray-50">
                                        <i class="fa-regular fa-pen-to-square text-gray-400"></i> {{ __('9c33677a-c8cb-4aa9-8c61-a58c03d68666') }}
                                    </button>
                                    <button wire:click="deletePlace('{{ $place->id }}')"
                                            wire:confirm="Bro có chắc chắn muốn xóa địa điểm này không? Hành động này không thể hoàn tác!"
                                            class="w-full flex items-center gap-2 px-3 py-2 text-rose-600 hover:bg-rose-50/50 text-left">
                                        <i class="fa-regular fa-trash-can text-rose-400"></i> {{ __('e5c0a051-93e9-40c7-8b63-82a1b26abbc4') }}
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="p-5 flex flex-col flex-1 justify-between">
                        <div class="space-y-1.5">
                            <span class="text-[10px] font-black uppercase tracking-widest text-rose-500 bg-rose-50 px-2 py-0.5 rounded-md inline-block">
                                {{ config('categories.checkin_types.' . $place->category . '.icon', config('categories.checkin_types.checkin.icon')) }}
                                {{ __(config('categories.checkin_types.' . $place->category . '.label', config('categories.checkin_types.checkin.label'))) }}
                            </span>

                            <h4 class="text-base font-black text-gray-900 tracking-tight line-clamp-1 group-hover:text-rose-500 transition-colors">
                                <a href="{{ route('place.detail', $place->slug) }}">{{ $place->title }}</a>
                            </h4>

                            <p class="text-xs text-gray-500 font-medium line-clamp-2 leading-relaxed">
                                {{ $place->description ?? __('465fea70-92ae-4814-877c-89c9cb4ef87e') }}
                            </p>
                        </div>

                        <div class="flex items-center justify-between pt-4 mt-4 border-t border-gray-50 text-[11px] text-gray-400 font-bold">
                            <div class="flex items-center gap-3">
                                <span class="flex items-center gap-1 {{ $place->isLikedBy(Auth::user()) ? 'text-rose-500' : '' }}">
                                    <i class="{{ $place->isLikedBy(Auth::user()) ? 'fa-solid' : 'fa-regular' }} fa-heart text-xs"></i>
                                    {{ $place->likes_count }}
                                </span>
                                <span class="flex items-center gap-1">
                                    <i class="fa-regular fa-comment text-xs"></i>
                                    {{ $place->comments_count }}
                                </span>
                            </div>

                            <span class="flex items-center gap-1 font-semibold text-gray-400">
                                <i class="fa-regular fa-eye"></i> {{ number_format($place->views ?? 0) }} {{ __('cd8b8c92-25e5-4a58-9e4a-9e4382489824') }}
                            </span>
                        </div>
                    </div>

                </div>
            @endforeach
        </div>
        @if($places->isNotEmpty())
        <div class="mt-8">
            {{ $places->links('livewire.pagination.custom-pagination') }}
        </div>
        @endif
    @endif

    <livewire:common.place-edit-modal />
</div>
