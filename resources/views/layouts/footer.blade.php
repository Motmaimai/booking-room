<footer aria-labelledby="footer-title" class="ck-paper relative overflow-x-clip border-t border-paper-300 pb-24 sm:pb-0">
    <div class="mx-auto max-w-[1600px] px-4 sm:px-6 lg:px-12">
        <div class="grid grid-cols-2 gap-x-6 gap-y-10 py-12 md:grid-cols-12 md:gap-10 md:py-14">

            {{-- Thương hiệu --}}
            <div class="col-span-2 md:col-span-5">
                <h2 id="footer-title" class="flex items-center gap-2.5">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-rose-500 text-white shadow-lg shadow-rose-500/30" aria-hidden="true">
                        <i class="fa-solid fa-location-dot"></i>
                    </span>
                    <span class="font-display text-2xl font-semibold tracking-tight text-ink">
                        CheckIn <span class="inline-block -rotate-3 rounded-md bg-rose-500 px-1.5 py-0.5 font-sans text-lg font-bold text-white">Nào!</span>
                    </span>
                </h2>
                <p class="mt-3 font-hand text-2xl text-rose-500 -rotate-1">{{ __('221c2201-0ca1-4ea3-a29a-337a1cf1d73a') }}</p>
                <p class="mt-2 max-w-sm text-sm leading-relaxed text-ink/60">{{ __('ae001945-125e-4cb0-8f22-1348386ad808') }}</p>

                <ul class="mt-5 flex items-center gap-2" aria-label="{{ __('560eb0a2-d435-4756-a520-edd36dd34c30') }}">
                    @foreach([['fa-facebook-f', 'Facebook'], ['fa-instagram', 'Instagram'], ['fa-tiktok', 'TikTok']] as [$icon, $label])
                        <li>
                            <a href="#" aria-label="{{ $label }}"
                                class="ck-focus flex h-10 w-10 items-center justify-center rounded-full bg-white text-ink/50 shadow-sm ring-1 ring-paper-300 transition hover:-translate-y-0.5 hover:text-rose-600 hover:ring-rose-300">
                                <i class="fab {{ $icon }} text-sm" aria-hidden="true"></i>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Khám phá --}}
            <nav aria-labelledby="footer-explore" class="md:col-span-2">
                <h3 id="footer-explore" class="text-[10px] font-bold uppercase tracking-[0.2em] text-ink/40">{{ __('a52230e8-9a6d-4081-86d2-db90a869cc1f') }}</h3>
                <ul class="mt-3 space-y-2.5 text-sm">
                    <li><a href="{{ route('place.index') }}" class="ck-focus rounded text-ink/70 transition hover:text-rose-600">{{ __('fd16794e-5970-480b-b2bb-5ddc28f71b04') }}</a></li>
                    <li><a href="{{ route('itinerary.index') }}" class="ck-focus rounded text-ink/70 transition hover:text-rose-600">{{ __('cba5858e-7fd8-463c-8ae0-b61a5107ef4a') }}</a></li>
                    <li><a href="{{ route('hotel.index') }}" class="ck-focus rounded text-ink/70 transition hover:text-rose-600">{{ __('55cde8bc-3e6d-40c9-9a1c-da5aabfe1290') }}</a></li>
                    <li><a href="{{ route('user.places.create') }}" class="ck-focus rounded text-ink/70 transition hover:text-rose-600">{{ __('02f3cb2f-38e7-4400-ba58-e0c96dc17968') }}</a></li>
                </ul>
            </nav>

            {{-- Hỗ trợ --}}
            <nav aria-labelledby="footer-help" class="md:col-span-2">
                <h3 id="footer-help" class="text-[10px] font-bold uppercase tracking-[0.2em] text-ink/40">{{ __('a9a5bb23-1fb1-40f8-9974-a6795b3859c9') }}</h3>
                <ul class="mt-3 space-y-2.5 text-sm">
                    <li><a href="{{ route('site.terms') }}" class="ck-focus rounded text-ink/70 transition hover:text-rose-600">{{ __('940d6755-9790-428e-84aa-fdc0545857cf') }}</a></li>
                    <li><a href="{{ route('site.privacy') }}" class="ck-focus rounded text-ink/70 transition hover:text-rose-600">{{ __('7dac06e1-1383-4faa-a61a-8f8083e7f6f7') }}</a></li>
                    <li><a href="{{ route('site.cookies') }}" class="ck-focus rounded text-ink/70 transition hover:text-rose-600">{{ __('4f2dbb7e-57a7-41f9-9687-ab43a1455c2d') }}</a></li>
                    <li><a href="mailto:vietnamcong.it@gmail.com" class="ck-focus rounded text-ink/70 transition hover:text-rose-600">{{ __('c6735b59-b4ba-4317-a390-55796f452cf3') }}</a></li>
                </ul>
            </nav>

            {{-- Bưu thiếp --}}
            <div class="col-span-2 md:col-span-3">
                <div class="relative rotate-[1deg] bg-white p-5 shadow-[0_14px_28px_-18px_rgba(20,33,61,0.45)] ring-1 ring-ink/5">
                    <span class="ck-postmark absolute -right-3 -top-4 h-16 w-16 border-rose-400 bg-white/90 text-rose-500" aria-hidden="true">
                        <span class="text-[7px] tracking-widest">Since</span>
                        <span class="font-display text-sm normal-case">2026</span>
                        <span class="text-[7px] tracking-widest">VN</span>
                    </span>
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-ink/40">{{ __('c521dafc-c38e-4f2c-98f6-5433db37b530') }}</p>
                    <p class="ck-ruled mt-2 font-hand text-xl leading-7 text-ink/70">{{ __('61dea040-8984-49bf-b17b-6c0b9711e37c') }}</p>
                    <a href="{{ route('user.places.create') }}" class="ck-focus mt-4 inline-flex items-center gap-2 rounded-full bg-rose-500 px-4 py-2 text-xs font-bold text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600">
                        <i class="fa-solid fa-camera-retro" aria-hidden="true"></i> {{ __('02f3cb2f-38e7-4400-ba58-e0c96dc17968') }}
                    </a>
                </div>
            </div>
        </div>

        <div class="ck-perforation" aria-hidden="true"></div>

        <div class="flex flex-col items-center justify-between gap-2 py-5 text-xs text-ink/50 sm:flex-row">
            <p>© {{ now()->year }} <span class="font-semibold text-ink/70">Checkin Nào</span>. Design by Nhất Dev</p>
            <p class="flex items-center gap-1.5"><i class="fa-solid fa-heart text-rose-400" aria-hidden="true"></i> {{ __('5562b092-ceba-4ea3-be62-bd5cccb47555') }}</p>
        </div>
    </div>
</footer>
