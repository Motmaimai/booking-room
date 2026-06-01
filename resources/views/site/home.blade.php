<x-app-layout>
    <div class="relative h-[600px] flex items-center justify-center bg-[#0f172a] overflow-hidden font-sans">
        <!-- Background Decor & Map -->
        <div class="absolute inset-0 overflow-hidden opacity-40">
            <!-- Glow Effects (Chuyển sang Rose) -->
            <div class="absolute top-[-10%] left-[-10%] w-[40%] h-[40%] bg-rose-500/20 rounded-full blur-[120px]"></div>
            <div class="absolute bottom-[-10%] right-[-10%] w-[40%] h-[40%] bg-rose-400/20 rounded-full blur-[120px]"></div>

            <!-- Bản đồ Việt Nam tối giản -->
            <div class="absolute inset-0 flex justify-center items-center opacity-10">
                <svg viewBox="0 0 500 800" class="h-full w-auto text-rose-200" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M250,50 C280,80 230,120 220,160 S260,250 260,320 S200,450 180,550 S230,680 240,750" stroke-dasharray="5 5" />
                </svg>
            </div>

            <!-- SVG Hành trình đoàn xe -->
            <svg class="absolute inset-0 w-full h-full" preserveAspectRatio="none" viewBox="0 0 1300 500">
                <defs>
                    <path id="checkinPath" d="M-50,350 Q250,100 500,300 T900,150 T1400,350" />
                </defs>

                <use href="#checkinPath" fill="none" stroke="rgba(244, 63, 94, 0.15)" stroke-width="2" stroke-dasharray="10,10" />

                <text font-size="30">
                    <textPath href="#checkinPath" startOffset="0%" dominant-baseline="central">
                        <!-- Đoàn xe từ trái sang phải -->
                        <tspan dy="-2" class="drop-shadow-[0_0_8px_rgba(244,63,94,0.6)]">🏍️</tspan>
                        <tspan dx="120" dy="0">🚲</tspan>
                        <tspan dx="120" dy="0">🛵</tspan>
                        <tspan dx="150" dy="2">🚌</tspan>
                        <tspan dx="120" dy="1">🚗</tspan>

                        <animate attributeName="startOffset" from="-40%" to="100%" dur="18s" repeatCount="indefinite" />
                    </textPath>
                </text>
            </svg>
        </div>

        <!-- Main Content -->
        <div class="relative z-10 text-center px-4 w-full max-w-3xl">
            <!-- Badge -->
            <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-rose-500/10 border border-rose-500/20 text-rose-100 text-sm mb-8 backdrop-blur-md">
                <span class="flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-2 w-2 rounded-full bg-rose-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-rose-500"></span>
                </span>
                Hơn 1,000+ điểm check-in cực hot tháng này
            </div>

            <!-- Container bao quanh để căn giữa -->
            <div class="flex flex-col items-center justify-center py-10  w-full">

                <h1 class="flex flex-col items-center leading-none font-sans text-center">
                    <!-- Nhãn nhỏ phía trên -->
                    <span class="text-sm md:text-base uppercase tracking-[0.2em] text-rose-500 font-semibold mb-3">
                        Khám phá điểm đến
                    </span>

                    <!-- Phần thân chính -->
                    <div class="flex flex-wrap items-center justify-center text-5xl md:text-8xl font-bold tracking-tighter italic uppercase">
                        <span class="text-white">Checkin</span>
                        <span class="ml-3 rounded-2xl bg-gradient-to-r from-rose-400 via-rose-500 to-pink-600 px-6 py-2 text-white shadow-xl transform -skew-x-6">
                            Nào!
                        </span>
                    </div>
                </h1>

            </div>

            <!-- Search Box -->
            <div class="relative group max-w-2xl mx-auto">
                <!-- Hiệu ứng viền phát sáng Rose -->
                <div class="absolute -inset-1 bg-gradient-to-r from-rose-600 to-rose-400 rounded-2xl blur opacity-30 group-hover:opacity-60 transition duration-500"></div>

                <form action="{{ route('place.index') }}" method="GET" class="relative group max-w-2xl mx-auto">
                    <div class="absolute -inset-1 bg-gradient-to-r from-rose-600 to-rose-400 rounded-2xl blur opacity-30 group-hover:opacity-60 transition duration-500"></div>

                    <div class="relative bg-white rounded-xl p-1.5 flex flex-col md:flex-row gap-1 shadow-2xl">
                        <div class="flex-1 flex items-center px-5 gap-3">
                            <span class="text-xl">📸</span>

                            <!-- Ô này chỉ để hiện tên cho đẹp, không có thuộc tính name để tránh gửi lên server -->
                            <input
                                list="provinces-list"
                                id="province-display"
                                placeholder="Địa điểm bạn muốn check-in?"
                                class="w-full border-none focus:ring-0 text-gray-800 py-4 font-semibold outline-none"
                                autocomplete="off"
                            >

                            <!-- Ô này mới là ô thực sự gửi data (id/key) lên server -->
                            <input type="hidden" name="province" id="province-real-value">

                            <datalist id="provinces-list">
                                @foreach(config('locations.vne_provinces') as $key => $name)
                                    <!-- Lưu key vào data-id -->
                                    <option value="{{ $name }}" data-id="{{ $key }}">
                                @endforeach
                            </datalist>

                            <script>
                            document.getElementById('province-display').addEventListener('input', function(e) {
                                const inputValue = e.target.value;
                                const options = document.querySelectorAll('#provinces-list option');
                                const hiddenInput = document.getElementById('province-real-value');

                                // Tìm key tương ứng với tên vừa chọn
                                let selectedId = "";
                                options.forEach(option => {
                                    if (option.value === inputValue) {
                                        selectedId = option.getAttribute('data-id');
                                    }
                                });

                                hiddenInput.value = selectedId;
                                console.log("Giá trị thực sẽ gửi đi:", hiddenInput.value); // Để bạn check thử
                            });
                            </script>
                        </div>

                        <button type="submit" class="bg-rose-500 hover:bg-rose-600 text-white px-10 py-4 rounded-lg font-bold transition-all transform active:scale-95 shadow-lg shadow-rose-500/40">
                            Khám phá ngay
                        </button>
                    </div>
                </form>
            </div>

            <!-- Hashtags -->
            <div class="mt-10 flex flex-wrap justify-center gap-6 text-rose-200/50 font-bold">
                <a href="#" class="hover:text-rose-400 transition-colors">#CheckinVietnam</a>
                <a href="#" class="hover:text-rose-400 transition-colors">#RoseTravel</a>
                <a href="#" class="hover:text-rose-400 transition-colors">#VivuMienTay</a>
                <a href="#" class="hover:text-rose-400 transition-colors">#PhuotLuon</a>
            </div>
        </div>
    </div>

    <livewire:new-places />

    <livewire:trending-places />

</x-app-layout>
