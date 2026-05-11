<x-app-layout>
    <div class="max-w-[1120px] mx-auto px-6 py-8">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold text-[#222222]">Phòng có bồn tắm sát sông trung tâm quận 1</h1>
            <div class="flex justify-between items-center mt-2">
                <div class="flex items-center gap-2 text-sm font-medium">
                    <span class="flex items-center gap-1"><i class="fa-solid fa-star"></i> 5,0</span>
                    <span>·</span>
                    <button class="underline">15 đánh giá</button>
                    <span>·</span>
                    <button class="underline font-semibold">Quận 1, Hồ Chí Minh, Việt Nam</button>
                </div>
                <div class="flex gap-4">
                    <button class="flex items-center gap-2 text-sm font-semibold underline p-2 hover:bg-gray-100 rounded-lg transition">
                        <i class="fa-solid fa-share-nodes"></i> Chia sẻ
                    </button>
                    <button class="flex items-center gap-2 text-sm font-semibold underline p-2 hover:bg-gray-100 rounded-lg transition">
                        <i class="fa-regular fa-heart"></i> Lưu
                    </button>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-4 grid-rows-2 gap-2 h-[480px] rounded-xl overflow-hidden relative">
            <div class="col-span-2 row-span-2">
                <img class="w-full h-full object-cover hover:brightness-90 transition cursor-pointer" src="https://picsum.photos/id/10/800/600" alt="Room 1">
            </div>
            <div class="col-span-1 row-span-1">
                <img class="w-full h-full object-cover hover:brightness-90 transition cursor-pointer" src="https://picsum.photos/id/11/400/300" alt="Room 2">
            </div>
            <div class="col-span-1 row-span-1">
                <img class="w-full h-full object-cover hover:brightness-90 transition cursor-pointer" src="https://picsum.photos/id/12/400/300" alt="Room 3">
            </div>
            <div class="col-span-1 row-span-1">
                <img class="w-full h-full object-cover hover:brightness-90 transition cursor-pointer" src="https://picsum.photos/id/13/400/300" alt="Room 4">
            </div>
            <div class="col-span-1 row-span-1">
                <img class="w-full h-full object-cover hover:brightness-90 transition cursor-pointer" src="https://picsum.photos/id/14/400/300" alt="Room 5">
            </div>

            <button class="absolute bottom-6 right-6 bg-white border border-black px-4 py-2 rounded-lg text-sm font-semibold shadow-md flex items-center gap-2 hover:bg-gray-100 transition">
                <i class="fa-solid fa-grip-vertical"></i> Hiển thị tất cả ảnh
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-12 mt-12">
            <div class="md:col-span-2">
                <div class="flex justify-between items-start pb-8 border-b border-gray-200">
                    <div>
                        <h2 class="text-2xl font-semibold">Toàn bộ căn hộ dịch vụ. Chủ nhà Thu</h2>
                        <p class="text-gray-600 mt-1">2 khách · 1 phòng ngủ · 1 giường · 1 phòng tắm</p>
                    </div>
                    <img class="w-14 h-14 rounded-full object-cover" src="https://i.pravatar.cc/150?u=thu" alt="Host Avatar">
                </div>

                <div class="py-8 border-b border-gray-200 flex flex-col gap-6">
                    <div class="flex gap-4">
                        <i class="fa-solid fa-door-open text-2xl mt-1 text-gray-700"></i>
                        <div>
                            <p class="font-semibold text-lg">Tự nhận phòng</p>
                            <p class="text-gray-500 text-sm">Bạn có thể tự nhận phòng với nhân viên tòa nhà.</p>
                        </div>
                    </div>
                    <div class="flex gap-4">
                        <i class="fa-solid fa-location-dot text-2xl mt-1 text-gray-700"></i>
                        <div>
                            <p class="font-semibold text-lg">Vị trí tuyệt vời</p>
                            <p class="text-gray-500 text-sm">95% khách gần đây đã xếp hạng 5 sao cho vị trí này.</p>
                        </div>
                    </div>
                    <div class="flex gap-4">
                        <i class="fa-solid fa-calendar-check text-2xl mt-1 text-gray-700"></i>
                        <div>
                            <p class="font-semibold text-lg">Hủy miễn phí trước 48 giờ</p>
                        </div>
                    </div>
                </div>

                <div class="py-8 border-b border-gray-200">
                    <p class="leading-7 text-gray-700">
                        Chào mừng bạn đến với căn hộ sang trọng nằm ngay trung tâm Quận 1... <br>
                        Không gian được thiết kế tinh tế với bồn tắm sát cửa sổ nhìn thẳng ra sông Sài Gòn, mang lại cảm giác thư giãn tuyệt đối cho chuyến nghỉ dưỡng của bạn.
                    </p>
                    <button class="mt-4 font-semibold underline flex items-center gap-1">Hiển thị thêm <i class="fa-solid fa-chevron-right text-xs"></i></button>
                </div>

                <div class="py-8">
                    <h3 class="text-2xl font-semibold mb-6">Nơi này có những gì cho bạn</h3>
                    <div class="grid grid-cols-2 gap-y-4">
                        <div class="flex items-center gap-4 text-gray-700"><i class="fa-solid fa-wifi w-6"></i> Wi-fi tốc độ cao</div>
                        <div class="flex items-center gap-4 text-gray-700"><i class="fa-solid fa-kitchen-set w-6"></i> Bếp đầy đủ tiện nghi</div>
                        <div class="flex items-center gap-4 text-gray-700"><i class="fa-solid fa-tv w-6"></i> TV thông minh</div>
                        <div class="flex items-center gap-4 text-gray-700"><i class="fa-solid fa-snowflake w-6"></i> Máy lạnh</div>
                        <div class="flex items-center gap-4 text-gray-700"><i class="fa-solid fa-bath w-6"></i> Bồn tắm riêng</div>
                    </div>
                    <button class="mt-8 border border-black px-6 py-3 rounded-lg font-semibold hover:bg-gray-100 transition">Hiển thị tất cả 25 tiện nghi</button>
                </div>
            </div>

            <div class="relative">
                <div class="sticky top-28 p-6 border border-gray-200 rounded-2xl shadow-xl bg-white">
                    <div class="flex justify-between items-center mb-6">
                        <div>
                            <span class="text-2xl font-bold">₫1.850.000</span>
                            <span class="text-gray-600 text-sm"> / đêm</span>
                        </div>
                        <div class="text-xs font-semibold">
                            <span class="flex items-center gap-1"><i class="fa-solid fa-star text-[10px]"></i> 5,0 · 15 đánh giá</span>
                        </div>
                    </div>

                    <div class="border border-gray-400 rounded-xl overflow-hidden mb-4">
                        <div class="grid grid-cols-2 border-b border-gray-400">
                            <div class="p-3 border-r border-gray-400 cursor-pointer hover:bg-gray-50">
                                <label class="block text-[10px] font-bold uppercase">Nhận phòng</label>
                                <span class="text-sm">12/05/2026</span>
                            </div>
                            <div class="p-3 cursor-pointer hover:bg-gray-50">
                                <label class="block text-[10px] font-bold uppercase">Trả phòng</label>
                                <span class="text-sm">15/05/2026</span>
                            </div>
                        </div>
                        <div class="p-3 cursor-pointer hover:bg-gray-50 flex justify-between items-center">
                            <div>
                                <label class="block text-[10px] font-bold uppercase">Khách</label>
                                <span class="text-sm">1 khách</span>
                            </div>
                            <i class="fa-solid fa-chevron-down text-sm"></i>
                        </div>
                    </div>

                    <button class="w-full bg-gradient-to-r from-rose-600 to-rose-500 text-white py-3 rounded-lg font-bold text-lg hover:shadow-lg transition mb-4">Đặt phòng</button>

                    <p class="text-center text-sm text-gray-500 mb-4">Bạn chưa bị tính phí</p>

                    <div class="flex flex-col gap-3 text-gray-600">
                        <div class="flex justify-between underline">
                            <span>₫1.850.000 x 3 đêm</span>
                            <span>₫5.550.000</span>
                        </div>
                        <div class="flex justify-between underline">
                            <span>Phí dịch vụ Airbnb</span>
                            <span>₫0</span>
                        </div>
                        <hr class="border-gray-200">
                        <div class="flex justify-between font-bold text-black text-lg">
                            <span>Tổng trước thuế</span>
                            <span>₫5.550.000</span>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex items-center gap-4 p-4 border border-gray-200 rounded-xl justify-center text-sm text-gray-500">
                    <i class="fa-solid fa-gem text-rose-500 text-xl"></i>
                    <span>Đây là một trong số ít chỗ ở tại khu vực này có bồn tắm.</span>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
