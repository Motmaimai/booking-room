<x-app-layout>
    <div class="relative h-[450px] flex items-center justify-center bg-[#0f172a] overflow-hidden">
        <div class="absolute inset-0">
            <div class="absolute top-[-10%] left-[-10%] w-[40%] h-[40%] bg-[#5f5cf0]/20 rounded-full blur-[120px]"></div>
            <div class="absolute bottom-[-10%] right-[-10%] w-[40%] h-[40%] bg-cyan-500/20 rounded-full blur-[120px]"></div>
        </div>

        <div class="relative z-10 text-center px-4 w-full max-w-3xl">
            <h1 class="text-4xl md:text-5xl font-extrabold text-white mb-6 tracking-tight">
                Khám phá những địa điểm <span class="text-[#7b79ff]">Check-in</span> ấn tượng nhất
            </h1>

            <div class="bg-white/10 backdrop-blur-md p-1.5 rounded-2xl border border-white/10 shadow-2xl">
                <div class="flex flex-col md:flex-row gap-2 bg-white rounded-xl p-2">
                    <input type="text" placeholder="Tìm thành phố, địa điểm hoặc từ khóa..." class="flex-1 border-none focus:ring-0 text-gray-700 px-4">
                    <button class="bg-[#5f5cf0] hover:bg-[#7b79ff] text-white px-8 py-3 rounded-lg font-semibold transition-all flex items-center justify-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        Khám phá ngay
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 py-16">
        <div class="mb-20" x-data="{
            scrollNext() { $refs.slider.scrollBy({ left: 350, behavior: 'smooth' }) },
            scrollPrev() { $refs.slider.scrollBy({ left: -350, behavior: 'smooth' }) }
        }">
            <div class="flex items-center justify-between mb-10">
                <h2 class="text-2xl font-bold text-gray-900 flex items-center gap-3">
                    <span class="w-2 h-8 bg-[#5f5cf0] rounded-full"></span>
                    Cộng đồng Check-in sôi động
                </h2>
                <div class="flex gap-2">
                    <button @click="scrollPrev" class="p-2 border rounded-full hover:bg-gray-100 active:scale-95 transition-all">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>
                    <button @click="scrollNext" class="p-2 border rounded-full hover:bg-gray-100 active:scale-95 transition-all">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 h-[600px]">

                <div class="md:col-span-3 overflow-hidden relative">
                    <div
                        x-ref="slider"
                        class="flex gap-4 overflow-x-auto snap-x snap-mandatory no-scrollbar h-full pb-4"
                        style="scrollbar-width: none; -ms-overflow-style: none;"
                    >
                        <div class="min-w-[70%] md:min-w-[65%] snap-start rounded-[2rem] overflow-hidden relative group cursor-pointer border shadow-sm">
                            <div class="absolute inset-0 bg-gray-200 transition-transform duration-700 group-hover:scale-110"></div>
                            <div class="absolute bottom-0 inset-x-0 p-8 bg-gradient-to-t from-black/80 to-transparent text-white">
                                <span class="bg-white/20 backdrop-blur-md px-3 py-1 rounded-full text-xs font-medium mb-3 inline-block">Xu hướng</span>
                                <h3 class="text-2xl font-bold">Quán Cà Phê View Đỉnh Tại Hà Nội</h3>
                                <p class="text-white/70 mt-2">Đăng bởi: Nguyễn Văn A • 2 giờ trước</p>
                            </div>
                        </div>

                        <div class="min-w-[50%] md:min-w-[32%] snap-start rounded-[2rem] overflow-hidden relative group cursor-pointer border shadow-sm">
                            <div class="absolute inset-0 bg-gray-300 transition-transform duration-700 group-hover:scale-110"></div>
                            <div class="absolute bottom-0 inset-x-0 p-6 bg-gradient-to-t from-black/80 to-transparent text-white">
                                <h3 class="font-bold text-lg">Địa điểm cắm trại bí mật</h3>
                                <p class="text-sm text-white/70">Thanh Hóa</p>
                            </div>
                        </div>

                        <div class="min-w-[70%] md:min-w-[65%] snap-start rounded-[2rem] overflow-hidden relative group cursor-pointer border shadow-sm">
                            <div class="absolute inset-0 bg-blue-100 transition-transform duration-700 group-hover:scale-110"></div>
                            <div class="absolute bottom-0 inset-x-0 p-8 bg-gradient-to-t from-black/80 to-transparent text-white">
                                <span class="bg-blue-500 px-3 py-1 rounded-full text-xs font-medium mb-3 inline-block">Mới nhất</span>
                                <h3 class="text-2xl font-bold">Hoàng hôn trên Đảo Ngọc</h3>
                                <p class="text-white/70 mt-2">Đăng bởi: Minh Trần • 5 giờ trước</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="md:col-span-1 grid grid-rows-2 gap-4 h-full">
                    <div class="rounded-[2rem] overflow-hidden relative group cursor-pointer border shadow-sm bg-gray-50 flex items-center justify-center p-6 text-center hover:bg-gray-100 transition-colors">
                        <div>
                            <div class="w-12 h-12 bg-blue-100 text-[#5f5cf0] rounded-full flex items-center justify-center mx-auto mb-4">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10l4 4v10a2 2 0 01-2 2z" /></svg>
                            </div>
                            <p class="font-bold text-gray-800">Khám phá 50+ địa điểm khác</p>
                            <span class="text-[#5f5cf0] text-sm font-semibold mt-2 inline-block transition-transform group-hover:translate-x-1">Xem list →</span>
                        </div>
                    </div>

                    <div class="rounded-[2rem] overflow-hidden relative group cursor-pointer border shadow-sm bg-[#f8fafc] flex flex-col items-center justify-center p-6 hover:border-orange-200 transition-all">
                        <div class="w-14 h-14 bg-orange-100 rounded-2xl flex items-center justify-center text-orange-500 mb-4 group-hover:rotate-12 transition-transform shadow-sm">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                        </div>
                        <p class="font-bold text-gray-900 text-center leading-tight">Đăng điểm<br>check-in của bạn</p>
                        <p class="text-xs text-gray-400 mt-2 italic">Chia sẻ để nhận quà 🎁</p>
                    </div>
                </div>

            </div>
        </div>

        <div class="grid md:grid-cols-2 gap-6 items-center">
            <div class="p-10 rounded-[2.5rem] bg-[#5f5cf0] text-white flex flex-col justify-between h-full shadow-xl shadow-blue-200">
                <div>
                    <h3 class="text-3xl font-bold mb-4">Bạn là chủ dịch vụ?</h3>
                    <p class="text-blue-100 text-lg mb-8">Đưa phòng nghỉ và dịch vụ của bạn đến gần hơn với cộng đồng du lịch.</p>
                </div>
                <div class="flex items-center justify-between">
                    <button class="bg-white text-[#5f5cf0] px-8 py-3 rounded-2xl font-bold hover:shadow-lg transition-all">Bắt đầu ngay</button>
                    <div class="text-5xl opacity-20"><i class="fas fa-store"></i></div>
                </div>
            </div>

            <div class="p-10 rounded-[2.5rem] bg-gray-900 text-white flex flex-col justify-between h-full shadow-xl shadow-gray-200">
                <div>
                    <h3 class="text-3xl font-bold mb-4">Mọi người đang đợi bạn</h3>
                    <p class="text-gray-400 text-lg mb-8">Chia sẻ những tấm hình check-in đẹp để nhận được nhiều tương tác nhất.</p>
                </div>
                <div class="flex items-center justify-between">
                    <button class="bg-[#7b79ff] text-white px-8 py-3 rounded-2xl font-bold hover:shadow-lg transition-all">Đăng bài viết</button>
                    <div class="text-5xl opacity-20"><i class="fas fa-camera-retro"></i></div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
