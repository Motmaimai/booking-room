<x-app-layout>
    @push('meta_seo')
        <title>Lịch sử đặt phòng của {{ Auth::user()->name }} | CheckinNao</title>

        <meta name="robots" content="noindex, nofollow">

        <meta property="og:type" content="website">
        <meta property="og:title" content="Lịch sử đặt phòng của {{ Auth::user()->name }} - CheckinNao">
        <meta property="og:description" content="Quản lý lịch sử đặt phòng, theo dõi các kỳ nghỉ và khoảnh khắc du lịch tuyệt vời của bạn tại CheckinNao.">
        <meta property="og:image" content="{{ data_get(Auth::user(), 'cover_photo') ? asset('storage/' . Auth::user()->cover_photo) : asset('images/default-dashboard-banner.jpg') }}">
        <meta property="og:url" content="{{ request()->url() }}">
        <meta property="og:site_name" content="CheckinNao">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="Lịch sử đặt phòng của {{ Auth::user()->name }} | CheckinNao">
    @endpush

    @php
        $statusCounts = \App\Models\Booking::where('user_id', Auth::id())
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $summary = [
            ['5d84bb0d-a318-4ca7-a648-e13cecfef329', ($statusCounts['pending'] ?? 0) + ($statusCounts['confirmed'] ?? 0), 'fa-plane-departure', 'text-sky-600 bg-sky-50'],
            ['3a9617ef-2f87-4152-8bc2-da4bb26f9d37', $statusCounts['checked_in'] ?? 0, 'fa-umbrella-beach', 'text-emerald-600 bg-emerald-50'],
            ['663d7c33-de80-4079-9bf8-0ce98fb72aa6', ($statusCounts['checked_out'] ?? 0) + ($statusCounts['completed'] ?? 0), 'fa-flag-checkered', 'text-ink/70 bg-ink/5'],
            ['d430407e-f241-4be8-926d-8ba795183ea5', $statusCounts['cancelled'] ?? 0, 'fa-ban', 'text-rose-600 bg-rose-50'],
        ];
    @endphp

    <div class="ck-paper -mx-4 md:mx-0 -mt-4 min-h-screen px-4 md:px-6 lg:px-8 pt-5 md:pt-8 pb-14">
        <div class="max-w-7xl mx-auto">
            <header class="mb-6 md:mb-8 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="flex items-start gap-3">
                    <a href="{{ route('user.dashboard') }}" aria-label="{{ __('0fce56aa-c307-4fd4-bf79-52fc2823da0f') }}"
                       class="ck-focus mt-1 flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-ink/60 shadow-sm ring-1 ring-ink/5 transition hover:text-rose-600">
                        <i class="fa-solid fa-arrow-left text-sm" aria-hidden="true"></i>
                    </a>
                    <div class="space-y-1.5">
                        <span class="ck-eyebrow">{{ __('f58953a2-9129-46ad-9b0b-a077b074fcf0') }}</span>
                        <h1 class="ck-heading text-3xl sm:text-4xl">{{ __('a2fc6de0-2c76-49da-864a-547b810015a8') }}</h1>
                        <p class="text-sm text-ink/60">{{ __('d9d54a6b-7a94-4736-9738-942fdd218e0c') }}</p>
                    </div>
                </div>
                <ul class="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:w-auto">
                    @foreach($summary as [$label, $count, $icon, $tone])
                        <li class="flex items-center gap-2.5 rounded-2xl bg-white px-3 py-2.5 shadow-sm ring-1 ring-ink/5">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl {{ $tone }}" aria-hidden="true"><i class="fa-solid {{ $icon }} text-sm"></i></span>
                            <span class="leading-tight">
                                <span class="block font-display text-xl font-semibold text-ink tabular-nums">{{ $count }}</span>
                                <span class="block text-[11px] font-semibold text-ink/50">{{ __($label) }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </header>

            <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 items-start">
                <div class="lg:col-span-8 min-w-0">
                    <livewire:user.booking-history />
                </div>
                <aside class="lg:col-span-4 space-y-6 lg:sticky lg:top-24">
                    <livewire:user.wallet-stats />
                    <livewire:user.transaction-history />
                </aside>
            </div>
        </div>
    </div>
</x-app-layout>
