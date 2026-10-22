{{--
    Khung chung cho trang đăng nhập / đăng ký: bảng ghim ảnh bên trái, trang sổ tay (form) bên phải.
    Slots: aside (nội dung bảng ghim, chỉ hiện trên desktop), default (nội dung trang sổ tay).
--}}
@props(['banner' => '/images/banner-login.jpg', 'caption' => null, 'width' => 'max-w-md'])

<div class="ck-paper min-h-screen text-ink">
    <div class="mx-auto grid min-h-screen max-w-7xl grid-cols-1 items-center gap-10 px-4 pb-10 pt-16 sm:px-6 lg:grid-cols-12 lg:px-10 lg:py-12">

        {{-- Bảng ghim kỷ niệm --}}
        <aside class="relative hidden lg:col-span-6 lg:block xl:col-span-7" aria-hidden="true">
            <a href="{{ url('/') }}" class="mb-8 inline-flex items-center gap-2.5" tabindex="-1">
                <span class="flex h-11 w-11 items-center justify-center rounded-full bg-rose-500 text-white shadow-lg shadow-rose-500/30"><i class="fa-solid fa-location-dot text-lg"></i></span>
                <span class="font-display text-2xl font-semibold tracking-tight">CheckIn <span class="inline-block -rotate-3 rounded-md bg-rose-500 px-1.5 py-0.5 font-sans text-lg font-bold text-white">Nào!</span></span>
            </a>

            <div class="rounded-[2rem] bg-[#7A4E2D] p-3 shadow-[0_30px_60px_-30px_rgba(60,35,15,0.7)]">
                <div class="ck-cork relative overflow-hidden rounded-[1.5rem] px-10 pb-12 pt-10">
                    <figure class="relative mx-auto w-[78%] -rotate-2 bg-white p-3 pb-14 shadow-[6px_14px_26px_-8px_rgba(40,20,5,0.6)]">
                        <span class="ck-pin text-rose-500"></span>
                        <div class="aspect-[4/3] overflow-hidden bg-paper-200">
                            <img src="{{ $banner }}" alt="" class="h-full w-full object-cover" onerror="this.remove()">
                        </div>
                        @if($caption)
                            <figcaption class="absolute inset-x-4 bottom-3 font-hand text-2xl text-ink/70">{{ $caption }}</figcaption>
                        @endif
                    </figure>
                    {{ $aside }}
                </div>
            </div>
        </aside>

        {{-- Trang sổ tay --}}
        <main class="lg:col-span-6 xl:col-span-5">
            <a href="{{ url('/') }}" class="mb-6 flex items-center justify-center gap-2.5 lg:hidden">
                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-rose-500 text-white shadow-lg shadow-rose-500/30" aria-hidden="true"><i class="fa-solid fa-location-dot"></i></span>
                <span class="font-display text-2xl font-semibold tracking-tight">CheckIn <span class="inline-block -rotate-3 rounded-md bg-rose-500 px-1.5 py-0.5 font-sans text-lg font-bold text-white">Nào!</span></span>
            </a>

            <div class="relative mx-auto {{ $width }}">
                <div class="ck-tape relative">
                    <div class="ck-ruled relative overflow-hidden rounded-[1.25rem] py-8 pl-12 pr-6 shadow-[0_24px_50px_-28px_rgba(20,33,61,0.55)] ring-1 ring-ink/10 sm:pl-16 sm:pr-10">
                        {{-- Gáy lò xo và lề đỏ của trang sổ --}}
                        <span class="ck-spiral absolute inset-y-0 left-0 w-6 sm:w-7" aria-hidden="true"></span>
                        <span class="absolute inset-y-0 left-9 w-px bg-rose-300/70 sm:left-12" aria-hidden="true"></span>
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>
