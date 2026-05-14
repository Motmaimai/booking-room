<?php

use Livewire\Component;
use App\Models\Place;
use App\Models\PlaceLike;
use App\Models\PlaceComment;
use Illuminate\Support\Facades\Auth;

new class extends Component {

    public function with(): array
    {
        $userId = Auth::id();

        // 1. Lấy tổng số địa điểm của Nhất
        $totalPlaces = Place::where('user_id', $userId)->count();

        // 2. Lấy tổng số lượt xem (Giả định bro có field views hoặc lấy tổng quan)
        // Nếu chưa có field views, mình tạm tính theo số lượng tương tác hoặc để demo
        $totalViews = Place::where('user_id', $userId)->sum('views');

        // 3. Lấy tổng số lượt yêu thích từ Model PlaceLike
        $totalLikes = PlaceLike::whereIn('place_id', function($query) use ($userId) {
            $query->select('id')->from('places')->where('user_id', $userId);
        })->count();

        // 4. Lấy 3 địa điểm mới nhất để hiển thị nhanh
        $recentPlaces = Place::where('user_id', $userId)
            ->with('primaryImage')
            ->latest()
            ->take(3)
            ->get();

        return [
            'totalPlaces' => $totalPlaces,
            'totalViews' => $totalViews,
            'totalLikes' => $totalLikes,
            'recentPlaces' => $recentPlaces,
            'user' => Auth::user(),
        ];
    }
}; ?>

<div class="min-h-screen bg-[#f8fafc] pb-12">
    {{-- Header Section --}}
    <div class="max-w-7xl mx-auto px-4 md:px-8 pt-10">
        <div class="flex flex-col md:flex-row justify-between items-end mb-10 gap-6">
            <div>
                <h1 class="text-4xl font-black text-gray-900 tracking-tighter uppercase leading-none">
                    Bảng điều khiển
                </h1>
                <p class="text-gray-400 font-bold text-sm mt-3 uppercase tracking-widest">
                    Chào mừng trở lại, {{ $user->name }}! ✨
                </p>
            </div>
            <a href="{{ route('user.places.create') }}" class="px-8 py-4 bg-[#fb7185] text-white rounded-[1.5rem] font-black text-xs uppercase tracking-[0.2em] hover:bg-[#f43f5e] transition-all shadow-xl shadow-rose-200 active:scale-95">
                + Đăng trải nghiệm mới
            </a>
        </div>

        {{-- Section 1: Bento Stats Cards --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
            {{-- Tổng địa điểm --}}
            <div class="bg-white p-8 rounded-[2.5rem] border border-gray-100 shadow-sm flex items-center gap-6 group hover:border-rose-200 transition-all">
                <div class="w-16 h-16 bg-rose-50 text-[#fb7185] rounded-2xl flex items-center justify-center text-3xl transition-transform group-hover:scale-110">
                    <i class="fa-solid fa-map-location-dot"></i>
                </div>
                <div>
                    <p class="text-[11px] font-black text-gray-400 uppercase tracking-[0.2em]">Địa điểm</p>
                    <p class="text-3xl font-black text-gray-900 leading-none mt-1">{{ $totalPlaces }}</p>
                </div>
            </div>

            {{-- Lượt xem --}}
            <div class="bg-white p-8 rounded-[2.5rem] border border-gray-100 shadow-sm flex items-center gap-6 group hover:border-blue-200 transition-all">
                <div class="w-16 h-16 bg-blue-50 text-blue-500 rounded-2xl flex items-center justify-center text-3xl transition-transform group-hover:scale-110">
                    <i class="fa-solid fa-eye"></i>
                </div>
                <div>
                    <p class="text-[11px] font-black text-gray-400 uppercase tracking-[0.2em]">Lượt xem</p>
                    <p class="text-3xl font-black text-gray-900 leading-none mt-1">{{ number_format($totalViews) }}</p>
                </div>
            </div>

            {{-- Yêu thích --}}
            <div class="bg-white p-8 rounded-[2.5rem] border border-gray-100 shadow-sm flex items-center gap-6 group hover:border-amber-200 transition-all">
                <div class="w-16 h-16 bg-amber-50 text-amber-500 rounded-2xl flex items-center justify-center text-3xl transition-transform group-hover:scale-110">
                    <i class="fa-solid fa-heart"></i>
                </div>
                <div>
                    <p class="text-[11px] font-black text-gray-400 uppercase tracking-[0.2em]">Yêu thích</p>
                    <p class="text-3xl font-black text-gray-900 leading-none mt-1">{{ $totalLikes }}</p>
                </div>
            </div>
        </div>

        {{-- Section 2: Main Layout --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

            {{-- Cột trái: Hoạt động gần đây --}}
            <div class="lg:col-span-2 space-y-6">
                <div class="flex justify-between items-center px-2">
                    <h3 class="text-xl font-black text-gray-900 uppercase tracking-tight">Vừa mới đăng tải</h3>
                    <a href="{{ route('user.places.list') }}" class="text-[10px] font-black text-[#fb7185] uppercase tracking-[0.2em] hover:underline">Quản lý tất cả</a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @forelse($recentPlaces as $place)
                        <div class="bg-white p-4 rounded-[2rem] border border-gray-100 shadow-sm flex flex-col gap-4">
                            <div class="h-40 rounded-[1.5rem] overflow-hidden bg-gray-50">
                                @if($place->primaryImage)
                                    <img src="{{ asset('storage/' . $place->primaryImage->image_path) }}" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-gray-200 text-3xl">
                                        <i class="fa-solid fa-image"></i>
                                    </div>
                                @endif
                            </div>
                            <div class="px-2 pb-2">
                                <h4 class="font-black text-gray-900 truncate">{{ $place->title }}</h4>
                                <p class="text-[10px] font-bold text-gray-400 uppercase mt-1">
                                    <i class="fa-solid fa-location-dot mr-1 text-[#fb7185]"></i> {{ $place->city }}
                                </p>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full py-12 text-center bg-white rounded-[2.5rem] border-2 border-dashed border-gray-100">
                            <p class="text-gray-400 font-bold uppercase text-xs tracking-widest">Chưa có bài viết nào</p>
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Cột phải: Profile & Tips --}}
            <div class="space-y-8">
                {{-- Card Profile --}}
                <div class="bg-white rounded-[2.5rem] border border-gray-100 p-8 shadow-sm text-center relative overflow-hidden group">
                    <div class="absolute top-0 left-0 w-full h-24 bg-[#fb7185] transition-transform group-hover:scale-110 duration-700"></div>
                    <div class="relative z-10">
                        <div class="w-24 h-24 rounded-[2rem] bg-white p-1 shadow-xl mx-auto mb-5">
                            <img src="https://ui-avatars.com/api/?name={{ urlencode($user->name) }}&background=fff&color=fb7185&size=128" class="w-full h-full rounded-[1.8rem] object-cover">
                        </div>
                        <h4 class="text-lg font-black text-gray-900 uppercase tracking-tight">{{ $user->name }}</h4>
                        <p class="text-gray-400 text-[10px] font-black uppercase tracking-[0.2em] mt-1 italic">Thành viên năng nổ</p>
                    </div>
                </div>

                {{-- Card Mẹo (Tip) --}}
                <div class="bg-gray-900 rounded-[2.5rem] p-8 text-white relative overflow-hidden">
                    <div class="absolute -bottom-8 -left-8 w-24 h-24 bg-[#fb7185]/20 rounded-full blur-2xl"></div>
                    <div class="relative z-10">
                        <div class="flex items-center gap-3 mb-4">
                            <i class="fa-solid fa-lightbulb text-amber-400 text-xl"></i>
                            <span class="text-[10px] font-black uppercase tracking-[0.3em] text-gray-400">Gợi ý cho Nhất</span>
                        </div>
                        <p class="text-sm font-medium leading-relaxed text-gray-300">
                            Đừng quên thêm <span class="text-white font-black italic">Mô tả chi tiết</span> để bài viết của bro dễ dàng xuất hiện trên thanh tìm kiếm nhé!
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
