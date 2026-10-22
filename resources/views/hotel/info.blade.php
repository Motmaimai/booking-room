<x-app-layout>
    @push('meta_seo')
        <title>Thiết lập Khách sạn & Phòng | CheckinNao</title>

        <meta name="robots" content="noindex, nofollow, noarchive">

        <meta property="og:type" content="website">
        <meta property="og:title" content="Hệ thống quản lý đối tác - CheckinNao">
        <meta property="og:description" content="Khu vực cấu hình thông tin khách sạn, phòng nghỉ và tiện ích dành cho đối tác doanh nghiệp của CheckinNao.">
        <meta property="og:image" content="{{ asset('og-image.png') }}">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:site_name" content="CheckinNao">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="Thiết lập Khách sạn & Phòng | CheckinNao">
    @endpush
    <div class="ck-paper -mx-4 md:mx-0 -mt-4 min-h-screen px-4 md:px-6 lg:px-8 pt-6 md:pt-10 pb-16">
        <div class="mx-auto max-w-6xl">

            <header class="mb-6 flex flex-col gap-4 md:mb-8 md:flex-row md:items-end md:justify-between">
                <div class="space-y-2">
                    <a href="{{ route('hotel.dashboard') }}" class="ck-focus inline-flex items-center gap-1.5 rounded-full text-xs font-bold text-ink/50 hover:text-rose-600">
                        <i class="fa-solid fa-chevron-left text-[10px]" aria-hidden="true"></i> {{ __('64de21af-f2c7-4543-91c5-b841f077a977') }}
                    </a>
                    <span class="ck-eyebrow flex">{{ __('9bfc0a54-f88a-4199-951e-625c558e4f52') }}</span>
                    <h1 class="ck-heading text-[2rem] sm:text-4xl lg:text-5xl">{{ __('610361e3-9179-4668-b7c4-7c2128d74cb3') }}</h1>
                    <p class="max-w-xl text-sm text-ink/60">{{ __('d6af809c-8b93-4661-aa5b-60ccfb73a636') }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-sky-50 px-3 py-1.5 text-xs font-bold text-sky-700 ring-1 ring-sky-200">
                        <i class="fa-solid fa-briefcase" aria-hidden="true"></i> {{ __('389f5b09-6f18-41b8-9cbc-cce1e2125a03') }}
                    </span>
                    @if($hotel->slug)
                        <a href="{{ route('hotel.detail', $hotel->slug) }}" target="_blank" rel="noopener"
                            class="ck-focus inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-xs font-bold text-ink shadow-sm ring-1 ring-paper-300 transition hover:text-rose-600">
                            <i class="fa-solid fa-eye text-rose-500" aria-hidden="true"></i> {{ __('7a91f639-e00c-4560-9773-269d5aca8d66') }}
                            <span class="sr-only">({{ __('9d299799-0216-463c-a267-54e473044cf4') }})</span>
                        </a>
                    @endif
                </div>
            </header>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-[13rem_1fr] lg:gap-8">
                {{-- Mục lục các phần --}}
                <nav aria-label="{{ __('3c535ec5-16d8-48d9-8b67-d81e7e7512f8') }}" class="lg:sticky lg:top-24 lg:self-start">
                    <ol class="no-scrollbar -mx-4 flex gap-2 overflow-x-auto px-4 pb-1 lg:mx-0 lg:flex-col lg:gap-1 lg:overflow-visible lg:px-0">
                        @foreach([
                            ['hi-profile', '01', '14c2351b-3e82-405b-8c22-d924f3d4102d', 'fa-id-card'],
                            ['hi-photos', '02', '320a65c5-b1b4-4fb8-a9b0-c5159dd994c6', 'fa-images'],
                            ['hi-rooms', '03', 'f8f88c41-afcd-46d8-962f-88bd68e7e702', 'fa-bed'],
                            ['hi-amenities', '04', 'bccc9077-193f-401c-a664-d7e215644283', 'fa-bell-concierge'],
                        ] as [$anchor, $no, $label, $icon])
                            <li class="shrink-0">
                                <a href="#{{ $anchor }}"
                                    class="ck-focus flex items-center gap-2.5 whitespace-nowrap rounded-full bg-white px-3.5 py-2 text-xs font-bold text-ink/70 shadow-sm ring-1 ring-paper-300 transition hover:text-rose-600 lg:rounded-2xl lg:py-2.5 lg:text-sm">
                                    <span class="font-display text-rose-500">{{ $no }}</span>
                                    <i class="fa-solid {{ $icon }} hidden w-4 text-center text-ink/30 lg:inline" aria-hidden="true"></i>
                                    {{ __($label) }}
                                </a>
                            </li>
                        @endforeach
                    </ol>
                    <p class="mt-4 hidden rounded-2xl bg-amber-100 px-4 py-3 font-hand text-lg leading-snug text-amber-900 lg:block -rotate-1">{{ __('d4e583b8-ccbb-43a5-906e-1867716135f1') }}</p>
                </nav>

                <div class="min-w-0 space-y-8">
                    <livewire:hotel.info-manager :hotel="$hotel" />

                    <livewire:hotel.image-manager :hotel="$hotel" />

                    <livewire:hotel.room-type-manager :hotel="$hotel" />

                    <livewire:hotel.amenities-manager :hotel="$hotel" />
                </div>
            </div>
        </div>
    </div>

</x-app-layout>
