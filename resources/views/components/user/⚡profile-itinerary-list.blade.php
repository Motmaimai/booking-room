<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\User;
use App\Models\Itinerary;
use Illuminate\Support\Facades\Auth;

new class extends Component {

    use WithPagination;

    public $userId;
    protected $listeners = ['itineraryUpdated' => '$refresh'];

    public function mount(User $user)
    {
        $this->userId = $user->id;
    }

    public function deleteItinerary($id)
    {
        $itinerary = Itinerary::where('id', $id)
            ->where('user_id', Auth::id())
            ->first();

        if ($itinerary) {
            $itinerary->days()->delete(); // Xóa các ngày trong lịch trình
            $itinerary->delete();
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
    @if($itineraries->isEmpty())
        <div class="text-center py-16 bg-white rounded-3xl border border-gray-100 shadow-sm px-4">
            <div class="text-4xl mb-3">🗺️</div>
            <h3 class="text-base font-black text-gray-800 uppercase tracking-wide">Chưa có lịch trình nào</h3>
            <p class="text-xs text-gray-400 mt-1 max-w-xs mx-auto">Chia sẻ lộ trình du lịch của bạn để cộng đồng cùng khám phá nhé!</p>
            @if(Auth::id() === $userId)
                <a href="{{ route('user.itinerary.create') }}" class="mt-4 inline-flex items-center gap-2 px-4 py-2 bg-rose-500 hover:bg-rose-600 text-white text-xs font-bold uppercase tracking-wider rounded-xl shadow-lg shadow-rose-200 transition-all">
                    <i class="fa-solid fa-map-location-dot"></i> Tạo lịch trình
                </a>
            @endif
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($itineraries as $itinerary)
                <div class="group bg-white rounded-3xl border border-gray-100 shadow-sm hover:shadow-xl hover:border-rose-100 transition-all duration-300 flex flex-col overflow-hidden relative" wire:key="itinerary-{{ $itinerary->id }}">

                    <div class="h-48 w-full bg-gray-100 relative overflow-hidden shrink-0">
                        <img src="{{ $itinerary->thumbnail ? asset('storage/'.$itinerary->thumbnail) : 'https://picsum.photos/600/400' }}"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                             alt="{{ $itinerary->title }}">

                        <div class="absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-transparent"></div>

                        <span class="absolute top-3 left-3 px-2.5 py-1 bg-black/60 backdrop-blur-md text-white text-[10px] font-black uppercase tracking-widest rounded-lg">
                            {{ $itinerary->days->count() }} Ngày
                        </span>

                        @if(Auth::id() === $userId)
                            <div class="absolute top-3 right-3" x-data="{ open: false }">
                                <button @click="open = !open" class="w-7 h-7 bg-white/90 backdrop-blur-md rounded-lg flex items-center justify-center text-gray-700 shadow-sm hover:bg-white transition-all">
                                    <i class="fa-solid fa-ellipsis-vertical text-xs"></i>
                                </button>

                                <div x-show="open"
                                    @click.away="open = false"
                                    x-cloak
                                    class="absolute right-0 mt-1 w-32 bg-white rounded-xl shadow-xl border border-gray-100 py-1 z-20 text-xs font-semibold"
                                    style="display: none;">

                                    <button wire:click="$dispatch('openItineraryEditModal', { id: '{{ $itinerary->id }}' })"
                                            @click="open = false"
                                            class="w-full flex items-center gap-2 px-3 py-2 text-gray-700 hover:bg-gray-50 text-left transition-colors">
                                        <i class="fa-regular fa-pen-to-square text-gray-400"></i> Chỉnh sửa
                                    </button>

                                    <button wire:click="deleteItinerary('{{ $itinerary->id }}')"
                                            wire:confirm="Bro có chắc chắn muốn xóa lịch trình này không?"
                                            class="w-full flex items-center gap-2 px-3 py-2 text-rose-600 hover:bg-rose-50/50 text-left transition-colors">
                                        <i class="fa-regular fa-trash-can text-rose-400"></i> Xóa
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="p-5 flex flex-col flex-1">
                        <h4 class="text-base font-black text-gray-900 tracking-tight line-clamp-2 group-hover:text-rose-500 transition-colors mb-2">
                            <a href="{{ route('itinerary.detail', $itinerary->slug) }}">{{ $itinerary->title }}</a>
                        </h4>
                        <p class="text-xs text-gray-500 font-medium line-clamp-2 leading-relaxed flex-1">
                            {{ $itinerary->description ?? 'Chưa có mô tả cho lịch trình này.' }}
                        </p>
                        <div class="mt-4 pt-4 border-t border-gray-100 flex items-center gap-4 text-[10px] text-gray-400 font-bold uppercase tracking-widest">
                            <div class="flex items-center gap-1.5">
                                <i class="fa-regular fa-comment-dots"></i>
                                <span>{{ $itinerary->comments_count }} bình luận</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if($itineraries->hasPages())
            <div class="mt-8">
                {{ $itineraries->links('livewire.pagination.custom-pagination') }}
            </div>
        @endif
    @endif
    <livewire:common.itinerary-edit-modal />
</div>
