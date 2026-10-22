{{-- Khung dùng chung cho các trang pháp lý (điều khoản, bảo mật, cookie) --}}
@props([
    'current',          // terms | privacy | cookies
    'eyebrow',
    'title',
    'intro',
    'icon' => 'fa-file-signature',
    'updated',
    'toc' => [],        // [[id, nhãn], ...]
])

@php
    $docs = [
        'terms' => ['route' => 'site.terms', 'icon' => 'fa-file-signature', 'label' => __('940d6755-9790-428e-84aa-fdc0545857cf')],
        'privacy' => ['route' => 'site.privacy', 'icon' => 'fa-shield-halved', 'label' => __('7dac06e1-1383-4faa-a61a-8f8083e7f6f7')],
        'cookies' => ['route' => 'site.cookies', 'icon' => 'fa-cookie-bite', 'label' => __('4f2dbb7e-57a7-41f9-9687-ab43a1455c2d')],
    ];
@endphp

<div class="ck-paper -mx-4 md:mx-0 -mt-4 min-h-screen px-4 md:px-6 lg:px-8 pt-6 md:pt-10 pb-16"
    x-data="{
        active: @js($toc[0][0] ?? null),
        init() {
            const io = new IntersectionObserver((entries) => {
                entries.forEach((e) => { if (e.isIntersecting) this.active = e.target.id; });
            }, { rootMargin: '-25% 0px -65% 0px' });
            this.$root.querySelectorAll('[data-legal-section]').forEach((el) => io.observe(el));
        }
    }">
    <div class="mx-auto max-w-6xl">

        {{-- Đầu trang --}}
        <header class="relative mb-8 md:mb-10">
            <nav aria-label="{{ __('42f98db0-a088-418a-8500-6492e42ae954') }}" class="no-scrollbar -mx-4 mb-6 flex gap-2 overflow-x-auto px-4 md:mx-0 md:px-0">
                @foreach($docs as $key => $doc)
                    <a href="{{ route($doc['route']) }}" @if($key === $current) aria-current="page" @endif
                        class="ck-focus inline-flex shrink-0 items-center gap-2 rounded-full px-4 py-2 text-xs font-bold transition {{ $key === $current ? 'bg-ink text-white shadow' : 'bg-white text-ink/60 ring-1 ring-paper-300 hover:text-ink' }}">
                        <i class="fa-solid {{ $doc['icon'] }} {{ $key === $current ? 'text-rose-300' : 'text-rose-500' }}" aria-hidden="true"></i>
                        {{ $doc['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="flex items-start justify-between gap-6">
                <div class="max-w-3xl space-y-3">
                    <span class="ck-eyebrow">{{ $eyebrow }}</span>
                    <h1 class="ck-heading text-[2.2rem] sm:text-5xl">{{ $title }}</h1>
                    <p class="text-sm leading-relaxed text-ink/60 md:text-base">{{ $intro }}</p>
                    <p class="inline-flex flex-wrap items-center gap-2 text-xs font-semibold text-ink/50">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 ring-1 ring-paper-300">
                            <i class="fa-regular fa-calendar-check text-rose-500" aria-hidden="true"></i> {{ __('dd501d90-6669-41e9-99d3-c78150e23907') }}: {{ $updated }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 ring-1 ring-paper-300">
                            <i class="fa-regular fa-clock text-rose-500" aria-hidden="true"></i> {{ __('2538f0d1-3ef6-4f65-b793-7d8df75b4c74', ['m' => max(3, count($toc))]) }}
                        </span>
                    </p>
                </div>
                <span class="ck-postmark hidden h-28 w-28 shrink-0 border-rose-400 bg-white/60 text-rose-500 md:flex" aria-hidden="true">
                    <i class="fa-solid {{ $icon }} text-2xl"></i>
                    <span class="mt-1.5 text-[8px] tracking-widest">CheckIn Nào</span>
                    <span class="mt-0.5 text-[7px] tracking-widest">{{ $updated }}</span>
                </span>
            </div>
        </header>

        <div class="grid grid-cols-1 gap-8 lg:grid-cols-[15rem_1fr] lg:gap-10">
            {{-- Mục lục --}}
            <aside class="lg:sticky lg:top-24 lg:self-start">
                <details class="group rounded-[1.5rem] bg-white shadow-sm ring-1 ring-paper-300 lg:hidden">
                    <summary class="ck-focus flex cursor-pointer list-none items-center justify-between rounded-[1.5rem] px-5 py-4 text-sm font-bold text-ink">
                        <span><i class="fa-solid fa-list-ol mr-2 text-rose-500" aria-hidden="true"></i>{{ __('b0652b54-5eb0-4cc3-81ef-8266bd67f9e6') }}</span>
                        <i class="fa-solid fa-chevron-down text-xs text-ink/40 transition-transform group-open:rotate-180" aria-hidden="true"></i>
                    </summary>
                    <ol class="space-y-1 border-t border-dashed border-paper-300 px-3 py-3">
                        @foreach($toc as $i => [$id, $label])
                            <li><a href="#{{ $id }}" class="ck-focus flex gap-2 rounded-xl px-2 py-1.5 text-sm text-ink/70 hover:bg-paper-100 hover:text-ink"><span class="font-display text-rose-500">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>{{ $label }}</a></li>
                        @endforeach
                    </ol>
                </details>

                <nav aria-label="{{ __('b0652b54-5eb0-4cc3-81ef-8266bd67f9e6') }}" class="hidden rounded-[1.5rem] bg-white p-4 shadow-sm ring-1 ring-paper-300 lg:block">
                    <p class="mb-2 px-2 text-[10px] font-bold uppercase tracking-[0.2em] text-ink/40">{{ __('b0652b54-5eb0-4cc3-81ef-8266bd67f9e6') }}</p>
                    <ol class="space-y-0.5">
                        @foreach($toc as $i => [$id, $label])
                            <li>
                                <a href="#{{ $id }}" :aria-current="active === @js($id) ? 'true' : null"
                                    :class="active === @js($id) ? 'bg-ink text-white' : 'text-ink/60 hover:bg-paper-100 hover:text-ink'"
                                    class="ck-focus flex gap-2 rounded-xl px-2 py-1.5 text-[13px] leading-snug transition">
                                    <span class="font-display" :class="active === @js($id) ? 'text-rose-300' : 'text-rose-500'">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                    <span>{{ $label }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </nav>

                <div class="mt-4 hidden -rotate-1 bg-amber-100 px-4 py-3 shadow-sm lg:block">
                    <p class="font-hand text-lg leading-snug text-amber-900">{{ __('d7f03b28-6bd9-43fe-bdfd-5a06de134d05') }}</p>
                    <a href="mailto:vietnamcong.it@gmail.com" class="ck-focus mt-1 inline-flex items-center gap-1.5 rounded text-xs font-bold text-amber-900 underline decoration-amber-400 underline-offset-2">
                        <i class="fa-regular fa-envelope" aria-hidden="true"></i> vietnamcong.it@gmail.com
                    </a>
                </div>
            </aside>

            {{-- Nội dung --}}
            <article class="min-w-0 rounded-[1.75rem] bg-white px-5 py-7 shadow-[0_18px_36px_-26px_rgba(20,33,61,0.45)] ring-1 ring-ink/5 md:px-10 md:py-10">
                <div class="space-y-10">
                    {{ $slot }}
                </div>

                <div class="mt-12 border-t border-dashed border-paper-300 pt-8">
                    <p class="mb-3 text-[10px] font-bold uppercase tracking-[0.2em] text-ink/40">{{ __('3618f7dc-e6a8-47b9-b478-925de156cef5') }}</p>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach($docs as $key => $doc)
                            @continue($key === $current)
                            <a href="{{ route($doc['route']) }}" class="ck-focus group flex items-center gap-3 rounded-2xl bg-paper-50 px-4 py-3 ring-1 ring-paper-300 transition hover:ring-rose-300">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-50 text-rose-500" aria-hidden="true"><i class="fa-solid {{ $doc['icon'] }}"></i></span>
                                <span class="flex-1 text-sm font-semibold text-ink">{{ $doc['label'] }}</span>
                                <i class="fa-solid fa-arrow-right text-xs text-ink/30 transition-transform group-hover:translate-x-0.5" aria-hidden="true"></i>
                            </a>
                        @endforeach
                    </div>
                    <p class="mt-6 rounded-2xl bg-paper-50 px-4 py-3 text-xs leading-relaxed text-ink/60 ring-1 ring-paper-300 lg:hidden">
                        {{ __('d7f03b28-6bd9-43fe-bdfd-5a06de134d05') }} <a href="mailto:vietnamcong.it@gmail.com" class="font-bold text-rose-600 underline">vietnamcong.it@gmail.com</a>
                    </p>
                </div>
            </article>
        </div>
    </div>
</div>
