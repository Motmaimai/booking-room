<?php

use Livewire\Component;
use App\Models\Itinerary;
use App\Models\ItineraryLike;
use App\Models\FavoriteItinerary;
use App\Models\Notification;
use Illuminate\Support\Str;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    use WithPagination;

    public $search = '';

    public function with()
    {
        $query = Itinerary::with(['user', 'days', 'likes' ,'comments'])
            ->where('is_published', true);

        if ($this->search) {
            $query->where('title', 'like', '%' . $this->search . '%');
        }

        return [
            'itineraries' => $query->latest()->paginate(24)
        ];
    }

    public function toggleFavorite($itineraryId)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $userId = Auth::id();
        $itinerary = Itinerary::with('user')->findOrFail($itineraryId);

        $existingFavorite = FavoriteItinerary::where('user_id', $userId)
            ->where('itinerary_id', $itineraryId)
            ->first();

        $actionUrl = route('itinerary.detail', $itinerary->slug);

        if ($existingFavorite) {
            if ($itinerary->user_id && $itinerary->user_id !== $userId) {
                Notification::where('user_id', $itinerary->user_id)
                    ->where('action_url', $actionUrl)
                    ->where('type', Notification::TYPE_INFO)
                    ->where('content', 'like', '%' . Auth::user()->name . '% đã lưu lịch trình%')
                    ->delete();
            }

            $existingFavorite->delete();

            $this->dispatch('notify', message: 'Đã xóa lịch trình khỏi mục yêu thích 🎉', type: 'info');
        } else {
            FavoriteItinerary::create([
                'user_id' => $userId,
                'itinerary_id' => $itineraryId,
            ]);

            if ($itinerary->user_id && $itinerary->user_id !== $userId) {
                $actorName = Auth::user()->name;
                $itineraryTitle = Str::limit($itinerary->title, 25);

                $recentNotification = Notification::where('user_id', $itinerary->user_id)
                    ->where('action_url', $actionUrl)
                    ->where('created_at', '>=', now()->subHours(24))
                    ->where('title', 'Lưu lịch trình 📌')
                    ->first();

                if ($recentNotification) {
                    $recentNotification->update([
                        'content'    => "$actorName và những người khác đã lưu lịch trình của bạn: \"$itineraryTitle\"",
                        'created_at' => now(),
                        'read_at'    => null
                    ]);
                } else {
                    Notification::create([
                        'user_id'    => $itinerary->user_id,
                        'title'      => 'Lưu lịch trình 📌',
                        'content'    => "$actorName đã lưu lịch trình của bạn: \"$itineraryTitle\"",
                        'icon'       => 'fa-solid fa-bookmark text-amber-500',
                        'type'       => Notification::TYPE_INFO,
                        'action_url' => $actionUrl,
                    ]);
                }
            }
            $this->dispatch('notify', message: 'Đã thêm lịch trình vào mục yêu thích 🎉', type: 'success');
        }
        $this->dispatch('favoriteUpdated');
    }

    public function toggleLike($itineraryId)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $userId = Auth::id();
        $itinerary = Itinerary::with('user')->findOrFail($itineraryId);

        $existingLike = ItineraryLike::where('user_id', $userId)
            ->where('itinerary_id', $itineraryId)
            ->first();

        $actionUrl = route('itinerary.detail', $itinerary->slug);

        if ($existingLike) {
            if ($itinerary->user_id && $itinerary->user_id !== $userId) {
                Notification::where('user_id', $itinerary->user_id)
                    ->where('action_url', $actionUrl)
                    ->where('type', Notification::TYPE_INFO)
                    ->where('content', 'like', '%' . Auth::user()->name . '%')
                    ->delete();
            }

            $existingLike->delete();
        } else {
            ItineraryLike::create([
                'user_id' => $userId,
                'itinerary_id' => $itineraryId,
            ]);

            if ($itinerary->user_id && $itinerary->user_id !== $userId) {
                $actorName = Auth::user()->name;
                $itineraryTitle = Str::limit($itinerary->title, 25);

                $recentNotification = Notification::where('user_id', $itinerary->user_id)
                    ->where('action_url', $actionUrl)
                    ->where('created_at', '>=', now()->subHours(24))
                    ->first();

                if ($recentNotification) {
                    $recentNotification->update([
                        'content'    => "$actorName và những người khác đã thích lịch trình của bạn: \"$itineraryTitle\"",
                        'created_at' => now(),
                        'read_at'    => null
                    ]);
                } else {
                    Notification::create([
                        'user_id'    => $itinerary->user_id,
                        'title'      => 'Lượt thích lịch trình ❤️',
                        'content'    => "$actorName đã thích lịch trình của bạn: \"$itineraryTitle\"",
                        'icon'       => 'fa-solid fa-heart text-rose-500',
                        'type'       => Notification::TYPE_INFO,
                        'action_url' => $actionUrl,
                    ]);
                }
            }
        }
    }

    public function shareItinerary($itineraryId)
    {
        $itinerary = Itinerary::findOrFail($itineraryId);
        $url = route('itinerary.detail', $itinerary->slug);
        $this->dispatch('openShareModal', url: $url, title: $itinerary->title);
    }

};
?>

<div class="max-w-[1600px] mx-auto">
    @push('meta_seo')
        <title>Lịch trình du lịch gợi ý - Cẩm nang khám phá từ cộng đồng | CheckinNao</title>
        <meta name="description" content="Khám phá hàng ngàn lịch trình du lịch chi tiết, lộ trình sống ảo và kinh nghiệm đi lại cực chất từ cộng đồng xê dịch tại CheckinNao. Lên kế hoạch cho chuyến đi ngay!">
        <meta name="keywords" content="lịch trình du lịch, kinh nghiệm du lịch, kế hoạch đi chơi, lịch trình check-in, cẩm nang du lịch, CheckinNao itineraries">

        <link rel="canonical" href="{{ url()->current() }}">

        <meta property="og:type" content="website">
        <meta property="og:title" content="Lịch trình du lịch gợi ý từ cộng đồng | CheckinNao">
        <meta property="og:description" content="Tự tay lên kế hoạch hoặc tham khảo hàng ngàn lộ trình du lịch chuyên nghiệp tại CheckinNao.">
        <meta property="og:image" content="{{ asset('og-image.png') }}">
        <meta property="og:url" content="{{ url()->current() }}">

        <script type="application/ld+json">
        {
            "@@context": "https://schema.org",
            "@@type": "CollectionPage",
            "name": "Danh sách lịch trình du lịch gợi ý",
            "url": "{{ url()->current() }}",
            "mainEntity": {
                @@type": "ItemList",
                "itemListElement": [
                    @foreach($itineraries as $index => $itinerary)
                    {
                        @@type": "ListItem",
                        "position": {{ ($itineraries->currentPage() - 1) * $itineraries->perPage() + $loop->iteration }},
                        "name": "{{ addslashes($itinerary->title) }}",
                        "url": "{{ route('itinerary.detail', $itinerary->slug) }}",
                        "image": "{{ $itinerary->thumbnail ? url('storage/'.$itinerary->thumbnail) : url('default-itinerary.jpg') }}"
                    }{{ !$loop->last ? ',' : '' }}
                    @endforeach
                ]
            }
        }
        </script>
    @endpush
    <div class="flex flex-col md:flex-row justify-between items-center gap-4 mb-10">
        <div>
            <h1 class="text-3xl font-black text-slate-900 uppercase tracking-tighter">Lịch trình gợi ý</h1>
            <p class="text-slate-400 font-medium text-sm">Khám phá những hành trình được cộng đồng chia sẻ.</p>
        </div>

        <div class="flex flex-col sm:flex-row items-center gap-3 w-full md:w-auto">
            <div class="relative w-full sm:w-80">
                <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="text" wire:model.live.debounce.300ms="search"
                    placeholder="Tìm kiếm lịch trình..."
                    class="w-full pl-11 pr-4 py-4 bg-white border border-slate-200 rounded-2xl focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 transition-all outline-none">
            </div>

            <a href="{{ route('user.itinerary.create') }}"
            class="w-full sm:w-auto flex items-center justify-center gap-2 px-6 py-4 bg-rose-500 hover:bg-rose-600 text-white font-semibold rounded-2xl shadow-lg shadow-rose-500/20 transition-all whitespace-nowrap">
                <i class="fa-solid fa-plus"></i>
                <span>Thêm lịch trình</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        @forelse($itineraries as $itinerary)
            <div class="group bg-white rounded-3xl border border-slate-100 p-5 shadow-sm hover:shadow-xl transition-all">
                <div class="block aspect-[16/10] overflow-hidden rounded-2xl mb-4 relative">
                    <a href="{{ route('itinerary.detail', $itinerary->slug) }}">
                        <img src="{{ $itinerary->thumbnail ? asset('storage/'.$itinerary->thumbnail) : 'https://picsum.photos/600/400' }}"
                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                    </a>

                    <div class="absolute top-5 left-5 bg-black/50 backdrop-blur text-white text-[10px] font-bold px-3 py-1 rounded-lg uppercase">
                        {{ $itinerary->days->count() }} Ngày
                    </div>

                    <div class="absolute top-4 right-4 flex items-center gap-2 z-25">
                        <button
                            wire:click.stop="toggleFavorite('{{ $itinerary->id }}')"
                            class="px-3.5 py-2 backdrop-blur-md rounded-full flex items-center gap-1.5 transition-all shadow-lg transform active:scale-90
                            {{ $itinerary->isFavoritedBy(auth()->user()) ? 'bg-amber-500 text-white shadow-amber-500/40' : 'bg-black/40 text-white hover:bg-black/60 border border-white/10' }}"
                            title="Lưu lịch trình">
                            <i class="fa-solid fa-bookmark text-xs {{ $itinerary->isFavoritedBy(auth()->user()) ? 'text-white' : 'text-amber-400' }}"></i>
                            <span class="text-xs font-black tracking-wide">{{ $itinerary->favoriteItineraries->count() }}</span>
                        </button>

                        <button
                            wire:click.stop="toggleLike('{{ $itinerary->id }}')"
                            class="px-3.5 py-2 backdrop-blur-md rounded-full flex items-center gap-1.5 transition-all shadow-lg transform active:scale-90
                            {{ $itinerary->isLikedBy(auth()->user()) ? 'bg-rose-500 text-white shadow-rose-500/40' : 'bg-black/40 text-white hover:bg-black/60 border border-white/10' }}"
                            title="Thích lịch trình">
                            <i class="fa-solid fa-heart text-xs {{ $itinerary->isLikedBy(auth()->user()) ? 'text-white animate-heartbeat' : 'text-rose-400' }}"></i>
                            <span class="text-xs font-black tracking-wide">{{ $itinerary->likes->count() }}</span>
                        </button>

                        <button
                            wire:click.stop="shareItinerary('{{ $itinerary->id }}')"
                            class="w-9 h-9 backdrop-blur-md rounded-full flex items-center justify-center transition-all shadow-lg transform active:scale-90 bg-black/40 text-white hover:bg-black/60 border border-white/10"
                            title="Chia sẻ lịch trình">
                            <i class="fa-solid fa-share text-xs text-slate-200"></i>
                        </button>
                    </div>
                </div>

                <a href="{{ route('itinerary.detail', $itinerary->slug) }}" class="block">
                    <h3 class="font-black text-slate-800 text-lg leading-tight mb-2 group-hover:text-rose-500 transition-colors line-clamp-1">
                        {{ $itinerary->title }}
                    </h3>
                </a>

                <p class="text-slate-500 text-xs line-clamp-2 h-8 mb-4">{{ $itinerary->description }}</p>

                <div class="flex items-center justify-between pt-4 border-t border-slate-50">
                    <a href="{{ route('user.profile', $itinerary->user->id) }}" class="flex items-center gap-2 hover:opacity-80 transition-opacity">
                        <img src="{{ $itinerary->user->avatar_url }}" class="w-6 h-6 rounded-full">
                        <span class="text-[10px] font-bold text-slate-600 uppercase">{{ $itinerary->user->name }}</span>
                        @if($itinerary->user->is_verified)
                            <i class="fa-solid fa-circle-check text-rose-500 text-[10px]"></i>
                        @endif
                    </a>

                    <div class="flex items-center gap-3 shrink-0 text-slate-400 text-xs font-bold">
                        <div class="flex items-center gap-1" title="Lượt xem">
                            <i class="fa-solid fa-eye text-[11px] text-slate-300"></i>
                            <span>{{ $itinerary->views ?? 0 }}</span>
                        </div>
                        <div class="flex items-center gap-1" title="Bình luận">
                            <i class="fa-solid fa-comment text-[11px] text-slate-300"></i>
                            <span>{{ $itinerary->comments->count() }}</span>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full py-20 text-center">
                <p class="text-slate-400">Chưa có lịch trình nào được đăng tải.</p>
            </div>
        @endforelse
    </div>

    @if($itineraries->isNotEmpty())
        <div class="p-8 border-t border-gray-50 bg-gray-50/30 flex justify-center">
            {{ $itineraries->links('livewire.pagination.custom-pagination') }}
        </div>
    @endif

    <livewire:common.share-modal />

</div>
