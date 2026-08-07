<?php

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\FavoritePlace;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    use WithPagination;

    public function removeFavorite($favoriteId)
    {
        $favorite = FavoritePlace::where('id', $favoriteId)
                                ->where('user_id', Auth::id())
                                ->first();

        if ($favorite) {
            $favorite->delete();
            $this->dispatch('favoriteUpdated');
            $this->dispatch('notify', ['message' => 'Đã xóa địa điểm khỏi mục yêu thích 🗑️', 'type' => 'info']);
        }
    }

    public function with(): array
    {
        $favorites = collect();

        if (Auth::check()) {
            $favorites = FavoritePlace::with(['place.images', 'place.province', 'place.category', 'place.user'])
                                    ->where('user_id', Auth::id())
                                    ->latest()
                                    ->paginate(9);
        }

        return [
            'favorites' => $favorites,
        ];
    }
};
?>

<div class="max-w-7xl mx-auto px-4 py-8">
    @if(!Auth::check())
        <div class="text-center py-20 bg-white rounded-[2rem] border border-slate-100 shadow-sm">
            <p class="text-slate-500 font-bold mb-4">Vui lòng đăng nhập để xem các địa điểm đã lưu của bro.</p>
            <a href="{{ route('login') }}" class="inline-block bg-rose-500 text-white font-black px-6 py-3 rounded-2xl shadow-lg shadow-rose-500/30">Đăng nhập ngay</a>
        </div>
    @elseif($favorites->isEmpty())
        <div class="text-center py-20 bg-white rounded-[2rem] border border-slate-100 shadow-sm">
            <span class="text-4xl mb-3 block">🏜️</span>
            <p class="text-slate-600 font-black text-lg">Chưa có địa điểm nào được lưu</p>
            <p class="text-slate-400 text-sm mt-1">Hãy bấm nút lưu (bookmark) ở các bài viết để lưu lại xem sau nhé!</p>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($favorites as $fav)
                @if($fav->place)
                    <div class="bg-white rounded-[2rem] shadow-xl overflow-hidden border border-slate-100 transition-all hover:shadow-2xl relative group">
                        <!-- Nút gỡ lưu nhanh khỏi danh sách -->
                        <button wire:click="removeFavorite('{{ $fav->id }}')"
                            wire:confirm="Bro có chắc muốn xóa địa điểm này khỏi danh sách yêu thích?"
                            class="absolute top-4 right-4 z-20 w-10 h-10 bg-black/60 backdrop-blur-md text-white rounded-full flex items-center justify-center hover:bg-rose-500 transition-colors shadow-lg"
                            title="Xóa khỏi danh sách lưu">
                            <i class="fa-solid fa-trash-can text-xs"></i>
                        </button>

                        <a href="{{ route('place.detail', $fav->place->slug) }}" class="block relative w-full h-[240px] overflow-hidden group">
                            @if($fav->place->images->count() > 0)
                                <img src="{{ asset('storage/' . $fav->place->images->first()->image) }}"
                                    class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
                            @endif
                            <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent"></div>

                            <div class="absolute bottom-0 left-0 p-6 w-full">
                                <div class="flex items-center gap-2 mb-1.5 text-white/90">
                                    @if($fav->place->category)
                                        <span class="bg-rose-500 text-[10px] font-black uppercase px-2 py-0.5 rounded-md">
                                            {{ $fav->place->category->name }}
                                        </span>
                                    @endif
                                    @if($fav->place->province)
                                        <span class="text-[11px] font-bold tracking-wider uppercase">📍 {{ $fav->place->province->name }}</span>
                                    @endif
                                </div>
                                <h3 class="text-xl font-black text-white leading-tight line-clamp-1">{{ $fav->place->title }}</h3>
                            </div>
                        </a>

                        <div class="p-5 flex items-center justify-between bg-slate-50/50 border-t border-slate-100">
                            <span class="text-[11px] font-bold text-slate-400">Đã lưu vào: {{ $fav->created_at->format('d/m/Y') }}</span>
                            <a href="{{ route('place.detail', $fav->place->slug) }}" class="text-xs font-black text-rose-600 hover:text-rose-700 flex items-center gap-1">
                                Xem chi tiết <i class="fa-solid fa-arrow-right text-[10px]"></i>
                            </a>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>

        <div class="mt-8">
            {{ $favorites->links('livewire.pagination.custom-pagination') }}
        </div>
    @endif
</div>
