<x-app-layout>
    <div class="relative min-h-[650px] lg:h-[620px] flex items-center bg-[#0f172a] overflow-hidden font-sans pt-16 lg:pt-0">

    <div class="absolute inset-0 overflow-hidden opacity-40 pointer-events-none">
        <div class="absolute top-[-20%] left-[-10%] w-[50%] h-[50%] bg-rose-500/15 rounded-full blur-[140px]"></div>
        <div class="absolute bottom-[-20%] right-[10%] w-[45%] h-[45%] bg-pink-500/15 rounded-full blur-[140px]"></div>

        <div class="absolute inset-0 bg-[linear-gradient(to_right,#ffffff03_1px,transparent_1px),linear-gradient(to_bottom,#ffffff03_1px,transparent_1px)] bg-[size:32px_32px]"></div>
    </div>

    <div class="relative z-10 max-w-7xl mx-auto px-4 md:px-6 w-full grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">

        <div class="lg:col-span-7 space-y-8 text-center lg:text-left flex flex-col items-center lg:items-start">

            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-rose-500/10 border border-rose-500/20 text-rose-300 text-xs font-semibold backdrop-blur-md tracking-wide animate-fade-in">
                <span class="flex h-2 w-2 relative">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-rose-500"></span>
                </span>
                Mạng xã hội xu hướng lữ hành Việt Nam
            </div>

            <div class="space-y-3 max-w-2xl">
                <h1 class="text-4xl md:text-6xl lg:text-7xl font-black tracking-tight uppercase italic leading-none text-white">
                    Ghi dấu <br class="hidden lg:block">
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-rose-400 via-rose-500 to-pink-500 drop-shadow-[0_0_30px_rgba(244,63,94,0.2)]">
                        Hành trình
                    </span>
                </h1>
                <p class="text-slate-400 text-sm md:text-base font-medium max-w-lg leading-relaxed">
                    Nơi hơn <span class="text-white font-bold">24,000+ phượt thủ</span> chia sẻ những khoảnh khắc check-in rực rỡ và bản đồ chinh phục 63 tỉnh thành.
                </p>
            </div>

            <div class="flex flex-col sm:flex-row items-center gap-4 pt-2">
                <div class="flex -space-x-3 overflow-hidden">
                    <img class="inline-block h-9 w-9 rounded-full ring-2 ring-slate-900 object-cover" src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=100&h=100&fit=crop" alt="">
                    <img class="inline-block h-9 w-9 rounded-full ring-2 ring-slate-900 object-cover" src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=100&h=100&fit=crop" alt="">
                    <img class="inline-block h-9 w-9 rounded-full ring-2 ring-slate-900 object-cover" src="https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=100&h=100&fit=crop" alt="">
                    <img class="inline-block h-9 w-9 rounded-full ring-2 ring-slate-900 object-cover" src="https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=100&h=100&fit=crop" alt="">
                </div>
                <div class="text-xs text-slate-400 font-medium text-center sm:text-left">
                    <span class="text-emerald-400 font-bold">● 1,204 thành viên</span> đang trực tuyến chia sẻ chuyến đi
                </div>
            </div>

            <div class="w-full max-w-xl bg-slate-900/60 border border-white/10 rounded-2xl p-4 shadow-2xl backdrop-blur-xl relative group transition-all duration-300 hover:border-rose-500/30">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-full bg-gradient-to-br from-rose-500 to-pink-600 flex items-center justify-center font-bold text-white shadow-md shadow-rose-500/20 flex-shrink-0">
                        {{ auth()->check() ? Str::upper(Str::substr(auth()->user()->name, 0, 1)) : '📸' }}
                    </div>

                    <div class="flex-1 space-y-3">
                        <a href="{{ route('user.places.create') }}" class="block w-full bg-slate-950/40 border border-slate-800 hover:border-slate-700 rounded-xl px-4 py-3 text-left transition-colors cursor-pointer">
                            <span class="text-xs md:text-sm font-medium text-slate-400">Bạn vừa đặt chân đến vùng đất mới nào? Chia sẻ ngay...</span>
                        </a>

                        <div class="flex items-center justify-between pt-1 flex-wrap gap-2">
                            <div class="flex items-center gap-3">
                                <a href="{{ route('user.places.create') }}" class="flex items-center gap-1.5 text-xs font-bold text-slate-400 hover:text-rose-400 transition-colors">
                                    <span class="text-sm">🖼️</span> Hình ảnh/Video
                                </a>
                                <a href="{{ route('user.places.create') }}" class="flex items-center gap-1.5 text-xs font-bold text-slate-400 hover:text-pink-400 transition-colors">
                                    <span class="text-sm">📍</span> Định vị tỉnh thành
                                </a>
                            </div>

                            <a href="{{ route('user.places.create') }}" class="px-4 py-1.5 bg-gradient-to-r from-rose-500 to-pink-600 hover:from-rose-600 hover:to-pink-700 text-white text-xs font-bold rounded-lg shadow-md shadow-rose-500/20 transition-all transform active:scale-95 inline-flex items-center gap-1">
                                Đăng bài 🚀
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <div class="lg:col-span-5 hidden lg:grid grid-cols-2 gap-4 relative h-[460px] items-center">

            <div class="space-y-4 -translate-y-4 animate-float-slow">
                <div class="relative rounded-2xl overflow-hidden group/card border border-white/15 aspect-[3/4] shadow-xl">
                    <img src="https://images.unsplash.com/photo-1528127269322-539801943592?q=80&w=600&auto=format&fit=crop" class="w-full h-full object-cover transition-transform duration-700 group-hover/card:scale-110" alt="Ninh Binh">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/20 to-transparent flex flex-col justify-end p-3">
                        <span class="text-[10px] uppercase font-bold text-rose-400 tracking-wider">🔥 Xu hướng</span>
                        <h4 class="text-xs font-bold text-white truncate">Tràng An, Ninh Bình</h4>
                    </div>
                </div>
                <div class="bg-slate-900/80 border border-white/10 rounded-xl p-3 backdrop-blur-md shadow-lg flex items-center gap-2.5">
                    <div class="text-base">✨</div>
                    <div class="min-w-0">
                        <p class="text-[10px] text-slate-400 font-semibold uppercase tracking-wide">Vừa cập bến</p>
                        <p class="text-xs font-bold text-white truncate">102+ địa điểm lội suối cực mát</p>
                    </div>
                </div>
            </div>

            <div class="space-y-4 translate-y-4 animate-float-delayed">
                <div class="bg-gradient-to-br from-rose-500/10 to-pink-500/5 border border-rose-500/20 rounded-xl p-4 backdrop-blur-md shadow-xl text-center space-y-1">
                    <p class="text-2xl font-black text-transparent bg-clip-text bg-gradient-to-r from-rose-400 to-pink-500">1,000+</p>
                    <p class="text-[10px] text-slate-300 font-bold uppercase tracking-wider">Khoảnh khắc / Tháng</p>
                </div>
                <div class="relative rounded-2xl overflow-hidden group/card border border-white/15 aspect-[3/4] shadow-xl">
                    <img src="https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?q=80&w=1920&auto=format&fit=crop" class="w-full h-full object-cover transition-transform duration-700 group-hover/card:scale-110" alt="Ha Giang">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/20 to-transparent flex flex-col justify-end p-3">
                        <span class="text-[10px] uppercase font-bold text-pink-400 tracking-wider">🏍️ Dân phượt</span>
                        <h4 class="text-xs font-bold text-white truncate">Đèo Mã Pí Lèng, Hà Giang</h4>
                    </div>
                </div>
            </div>

            <div class="absolute -right-4 -bottom-4 w-24 h-24 bg-gradient-to-r from-rose-500/10 to-transparent rounded-full blur-xl pointer-events-none"></div>
        </div>

    </div>
</div>

<style>
    @keyframes float {
        0%, 100% { transform: translateY(-16px); }
        50% { transform: translateY(-4px); }
    }
    @keyframes floatDelayed {
        0%, 100% { transform: translateY(16px); }
        50% { transform: translateY(28px); }
    }
    .animate-float-slow {
        animation: float 6s ease-in-out infinite;
    }
    .animate-float-delayed {
        animation: floatDelayed 6s ease-in-out infinite;
    }
</style>

    <livewire:travel-map-progress />

    <livewire:new-places />

    <livewire:trending-places />

</x-app-layout>
