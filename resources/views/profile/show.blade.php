<x-app-layout>
    <div class="max-w-[1120px] mx-auto px-6 py-12">
        <div class="flex flex-col md:flex-row gap-12">

            <div class="md:w-1/3">
                <div class="sticky top-28">
                    <div class="bg-white rounded-3xl shadow-2xl border border-gray-100 p-8 flex flex-col items-center">
                        <div class="relative">
                            <img class="w-32 h-32 rounded-full object-cover"
                                 src="https://i.pravatar.cc/150?u=host123" alt="User Avatar">
                            <div class="absolute bottom-2 right-2 bg-rose-500 text-white p-1.5 rounded-full border-4 border-white">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"></path></svg>
                            </div>
                        </div>

                        <h1 class="text-3xl font-bold mt-4">Thu</h1>
                        <p class="text-gray-600 font-medium">Chủ nhà</p>

                        <div class="w-full mt-8 space-y-4">
                            <div class="flex items-center gap-3">
                                <i class="fa-solid fa-cake-candles text-gray-500"></i>
                                <span class="text-sm font-light">Đã tham gia vào tháng 05 năm 2022</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <i class="fa-solid fa-briefcase text-gray-500"></i>
                                <span class="text-sm font-light">Nghề nghiệp: Thiết kế nội thất</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 border border-gray-200 rounded-2xl p-6">
                        <h3 class="font-bold text-lg mb-4">Thông tin đã xác minh của Thu</h3>
                        <div class="space-y-3">
                            <div class="flex items-center gap-2"><i class="fa-solid fa-check text-green-600"></i> Danh tính</div>
                            <div class="flex items-center gap-2"><i class="fa-solid fa-check text-green-600"></i> Địa chỉ email</div>
                            <div class="flex items-center gap-2"><i class="fa-solid fa-check text-green-600"></i> Số điện thoại</div>
                        </div>
                        <button class="mt-6 text-sm font-semibold underline">Tìm hiểu thêm</button>
                    </div>
                </div>
            </div>

            <div class="md:w-2/3">
                <section>
                    <h2 class="text-3xl font-semibold mb-6">Giới thiệu về Thu</h2>
                    <p class="text-gray-600 leading-8 text-lg italic">
                        "Xin chào! Mình là Thu. Mình có niềm đam mê lớn với du lịch và trang trí nhà cửa.
                        Mục tiêu của mình là tạo ra những không gian ấm cúng, đậm chất nghệ thuật để các bạn
                        có thể tận hưởng kỳ nghỉ tại Sài Gòn một cách trọn vẹn nhất. Rất mong được đón tiếp các bạn!"
                    </p>

                    <div class="flex gap-8 mt-8 border-b border-gray-200 pb-10">
                        <div>
                            <span class="block font-bold text-xl">15</span>
                            <span class="text-xs text-gray-500 uppercase font-bold tracking-wider">Đánh giá</span>
                        </div>
                        <div>
                            <span class="block font-bold text-xl">5.0</span>
                            <span class="text-xs text-gray-500 uppercase font-bold tracking-wider">Xếp hạng</span>
                        </div>
                        <div>
                            <span class="block font-bold text-xl">2</span>
                            <span class="text-xs text-gray-500 uppercase font-bold tracking-wider">Năm kinh nghiệm</span>
                        </div>
                    </div>
                </section>

                <section class="mt-12">
                    <h2 class="text-2xl font-semibold mb-8 italic">Phòng cho thuê của Thu</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">

                        <div class="group cursor-pointer">
                            <div class="relative aspect-[4/3] rounded-xl overflow-hidden">
                                <img src="https://picsum.photos/id/101/600/400" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                            </div>
                            <div class="mt-3">
                                <div class="flex justify-between items-center font-semibold">
                                    <span>Căn hộ dịch vụ tại Quận 1</span>
                                    <span class="flex items-center gap-1 text-sm"><i class="fa-solid fa-star text-[10px]"></i> 5,0</span>
                                </div>
                                <p class="text-sm text-gray-500">Chỗ ở này có bồn tắm sát cửa sổ nhìn ra sông...</p>
                                <p class="mt-1 font-bold text-sm">₫2.100.000 <span class="font-normal text-gray-600">/ đêm</span></p>
                            </div>
                        </div>

                        <div class="group cursor-pointer">
                            <div class="relative aspect-[4/3] rounded-xl overflow-hidden">
                                <img src="https://picsum.photos/id/102/600/400" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                            </div>
                            <div class="mt-3">
                                <div class="flex justify-between items-center font-semibold">
                                    <span>Phòng Studio phong cách Indochine</span>
                                    <span class="flex items-center gap-1 text-sm"><i class="fa-solid fa-star text-[10px]"></i> 4,9</span>
                                </div>
                                <p class="text-sm text-gray-500">Không gian yên tĩnh nằm trong hẻm cũ Sài Gòn...</p>
                                <p class="mt-1 font-bold text-sm">₫1.550.000 <span class="font-normal text-gray-600">/ đêm</span></p>
                            </div>
                        </div>

                    </div>
                </section>

                <div class="mt-12 pt-12 border-t border-gray-200">
                    <button class="bg-gray-900 text-white px-8 py-3 rounded-lg font-bold hover:bg-black transition">
                        Báo cáo hồ sơ này
                    </button>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
