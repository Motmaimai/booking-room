<?php

use Livewire\Component;
use App\Models\Itinerary;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    use WithPagination;

    public $search = '';

    public function with()
    {
        $query = Itinerary::with(['user', 'days'])
            ->where('is_published', true);

        if ($this->search) {
            $query->where('title', 'like', '%' . $this->search . '%');
        }

        return [
            'itineraries' => $query->latest()->paginate(24)
        ];
    }
};
?>

<div class="max-w-[1600px] mx-auto px-6 py-8">
    @push('meta_seo')
        <title>Lịch trình du lịch gợi ý - Cẩm nang khám phá từ cộng đồng | CheckinNao</title>
        <meta name="description" content="Khám phá hàng ngàn lịch trình du lịch chi tiết, lộ trình sống ảo và kinh nghiệm đi lại cực chất từ cộng đồng xê dịch tại CheckinNao. Lên kế hoạch cho chuyến đi ngay!">
        <meta name="keywords" content="lịch trình du lịch, kinh nghiệm du lịch, kế hoạch đi chơi, lịch trình check-in, cẩm nang du lịch, CheckinNao itineraries">

        <!-- Canonical (Tự động lấy URL hiện tại, bỏ qua tham số page nếu muốn chuẩn SEO hơn) -->
        <link rel="canonical" href="{{ url()->current() }}">

        <!-- Open Graph -->
        <meta property="og:type" content="website">
        <meta property="og:title" content="Lịch trình du lịch gợi ý từ cộng đồng | CheckinNao">
        <meta property="og:description" content="Tự tay lên kế hoạch hoặc tham khảo hàng ngàn lộ trình du lịch chuyên nghiệp tại CheckinNao.">
        <meta property="og:image" content="{{ asset('og-image.png') }}">
        <meta property="og:url" content="{{ url()->current() }}">

        <!-- Schema Markup cho danh sách lịch trình -->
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
    {{-- Header & Search --}}
    <div class="flex flex-col md:flex-row justify-between items-center gap-4 mb-10">
        <div>
            <h1 class="text-3xl font-black text-slate-900 uppercase tracking-tighter">Lịch trình gợi ý</h1>
            <p class="text-slate-400 font-medium text-sm">Khám phá những hành trình được cộng đồng chia sẻ.</p>
        </div>
        <div class="relative w-full md:w-96">
            <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
            <input type="text" wire:model.live.debounce.300ms="search"
                placeholder="Tìm kiếm lịch trình..."
                class="w-full pl-11 pr-4 py-4 bg-white border border-slate-200 rounded-2xl focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 transition-all outline-none">
        </div>
    </div>

    {{-- Grid Lịch trình --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        @forelse($itineraries as $itinerary)
            <div class="group bg-white rounded-3xl border border-slate-100 p-5 shadow-sm hover:shadow-xl transition-all">
                {{-- Ảnh bìa (Lấy từ ngày đầu tiên hoặc ảnh mặc định) --}}
                <a href="{{ route('itinerary.detail', $itinerary->slug) }}" class="block aspect-[16/10] overflow-hidden rounded-2xl mb-4 relative">
                    <img src="{{ $itinerary->thumbnail ? asset('storage/'.$itinerary->thumbnail) : 'https://picsum.photos/600/400' }}"
                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                    <div class="absolute top-3 left-3 bg-black/50 backdrop-blur text-white text-[10px] font-bold px-3 py-1 rounded-lg uppercase">
                        {{ $itinerary->days->count() }} Ngày
                    </div>
                </a>

                <a href="{{ route('itinerary.detail', $itinerary->slug) }}" class="block">
                    <h3 class="font-black text-slate-800 text-lg leading-tight mb-2 group-hover:text-rose-500 transition-colors line-clamp-1">
                        {{ $itinerary->title }}
                    </h3>
                </a>

                <p class="text-slate-500 text-xs line-clamp-2 h-8 mb-4">{{ $itinerary->description }}</p>

                <div class="flex items-center justify-between pt-4 border-t border-slate-50">
                    <div class="flex items-center gap-2">
                        <img src="{{ $itinerary->user->avatar_url }}" class="w-6 h-6 rounded-full">
                        <span class="text-[10px] font-bold text-slate-600 uppercase">{{ $itinerary->user->name }}</span>
                    </div>
                    <span class="text-[10px] font-bold text-slate-300">{{ $itinerary->created_at->format('d/m/Y') }}</span>
                </div>
            </div>
        @empty
            <div class="col-span-full py-20 text-center">
                <p class="text-slate-400">Chưa có lịch trình nào được đăng tải.</p>
            </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if($itineraries->isNotEmpty())
        <div class="p-8 border-t border-gray-50 bg-gray-50/30 flex justify-center">
            {{ $itineraries->links('livewire.pagination.custom-pagination') }}
        </div>
    @endif
</div>
