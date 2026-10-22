@php
    $code = trim($__env->yieldContent('code'));
    $message = trim($__env->yieldContent('message'));
    $title = trim($__env->yieldContent('title'));

    // Nội dung theo từng mã lỗi: icon, nhãn con dấu, lời viết tay, tiêu đề, mô tả, hành động chính
    $pages = [
        '401' => ['fa-id-card', 'dd4b4877-c8bf-4a9f-83a9-827d77e7d7ce', '3be6575e-3317-4d10-8c19-d1a83cb2ae02', 'a486bbe1-2716-43fb-9deb-0cd85f499cbb', '2fdf69e1-b8ac-4496-ad3b-e0e223eeda47', 'login'],
        '402' => ['fa-wallet', 'b6dc612d-e18f-4a90-be75-aeb1d96325c6', '0c7481d1-53b7-47a4-a021-f1ceb053da14', '54d71185-b4e9-4015-94c7-5b17ee04d98e', '13b640f1-4342-4081-a01f-c41044b2ebe7', 'home'],
        '403' => ['fa-passport', '8a3dc140-f846-4458-889c-dbe4ff9e1ffb', '94a87fea-c7c8-48ce-92a4-4b3457480da3', '061d5b3b-a9a6-424a-871d-ccb643b9b3a9', '388e662d-75d0-479e-8933-4f9d52a2b440', 'home'],
        '404' => ['fa-map-location-dot', '4d80f6cb-4c71-458c-a21d-7345207b2584', 'c17c141b-ee9c-4f4a-83bf-e81a9a3b4d5b', 'a4949ae0-e416-4435-be5d-1c176b2c1c8d', '3cb1e297-c6e7-4654-83c8-ce390c76f508', 'home'],
        '419' => ['fa-hourglass-end', '4c3d5e88-046d-4b04-b33d-e0634e920ec5', 'e9169164-873e-4223-a953-ac390b435266', '0a914fcb-a0ba-49f5-a30e-15ac9dc63508', 'e3a6e13f-75d6-4896-ad3d-78498ba7fc85', 'back'],
        '429' => ['fa-traffic-light', '21efe42a-017c-4e05-9196-9f637f91ab4d', 'dad72b73-ce86-4844-afaf-74015e840915', '7e69e16b-65d4-45a9-9743-33f4bc0d45f2', '0febf173-f62c-4c14-bc13-fe33373112f3', 'reload'],
        '500' => ['fa-screwdriver-wrench', '369f549c-3456-4a82-a6b4-1b6269936d79', '80d5f98f-dcdf-4eb3-83f4-99f83fd66e06', '9c4874ac-6655-4330-b47d-3b0b88b0fd3a', 'b67dac5e-334a-4b5f-abe8-d4b49c5b069d', 'reload'],
        '503' => ['fa-person-digging', 'dbc757ec-c788-42a7-95f7-a6a9a278faa7', '642f91e6-b955-40b3-b7b5-0281d73bc647', '94b78b2e-95ed-41ce-bd0c-dc62dd7fea36', '61938702-5406-40e1-91fb-ed7950cc6c22', 'reload'],
    ];
    [$icon, $stamp, $hand, $heading, $desc, $primary] = $pages[$code] ?? ['fa-compass', '302030bb-3292-4763-a152-6a2f0a6f7ea9', '2f3f7e2b-b807-4e13-a0d0-d5385bfa701b', '5f00f55b-e217-4866-bead-9e6fd298f0d6', 'b1b02432-a7ad-4576-add0-bfc82232d508', 'home'];

    // Thời gian chờ (giây) do server gửi kèm (429 / 503)
    $retryAfter = null;
    if (isset($exception) && method_exists($exception, 'getHeaders')) {
        $retry = $exception->getHeaders()['Retry-After'] ?? null;
        $retryAfter = is_numeric($retry) ? min((int) $retry, 3600) : null;
    }

    $isGuest = ! auth()->check();
    if ($primary === 'login' && ! $isGuest) {
        $primary = 'home';
    }

    // Nạp CSS của ứng dụng; nếu chưa build (manifest thiếu) thì dùng Tailwind CDN để trang lỗi vẫn hiển thị được
    try {
        $viteTags = app(\Illuminate\Foundation\Vite::class)(['resources/css/app.css'])->toHtml();
    } catch (\Throwable $e) {
        $viteTags = null;
    }

    $btn = 'ck-focus inline-flex items-center justify-center gap-2 rounded-2xl px-5 py-3 text-sm font-bold transition active:scale-[0.98]';
    $btnPrimary = $btn.' bg-rose-500 text-white shadow-lg shadow-rose-500/25 hover:bg-rose-600 disabled:cursor-not-allowed disabled:opacity-60';
    $btnGhost = $btn.' bg-white text-ink ring-1 ring-ink/15 hover:ring-rose-300';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="bg-[#FBF6EE]">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">

        <title>{{ $code }} · {{ __($heading) }} - CheckinNao</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@600;700&family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

        @if ($viteTags)
            {!! $viteTags !!}
        @else
            <script src="https://cdn.tailwindcss.com"></script>
        @endif
    </head>
    <body class="ck-paper min-h-screen font-sans text-ink antialiased">
        <main class="mx-auto flex min-h-screen max-w-4xl flex-col items-center justify-center px-4 py-10 sm:px-6">
            <a href="{{ url('/') }}" class="ck-focus mb-8 inline-flex items-center gap-2.5 rounded-full">
                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-rose-500 text-white shadow-lg shadow-rose-500/30" aria-hidden="true"><i class="fa-solid fa-location-dot"></i></span>
                <span class="font-display text-2xl font-semibold tracking-tight">CheckIn <span class="inline-block -rotate-3 rounded-md bg-rose-500 px-1.5 py-0.5 font-sans text-lg font-bold text-white">Nào!</span></span>
            </a>

            {{-- Vé lên tàu bị "hoãn chuyến" --}}
            <article class="ck-ticket md:ck-ticket-v w-full bg-white shadow-[0_30px_60px_-30px_rgba(20,33,61,0.45)] [--ck-notch:calc(100%-9.5rem)] md:[--ck-notch-x:calc(100%-15rem)]"
                     aria-labelledby="error-title">
                <div class="flex flex-col md:flex-row">
                    {{-- Thân vé --}}
                    <div class="relative flex-1 px-6 pb-8 pt-7 sm:px-10 md:py-10">
                        <span class="ck-postmark absolute right-5 top-5 h-20 w-20 border-rose-400 text-rose-500 sm:right-8 sm:top-7 sm:h-24 sm:w-24" aria-hidden="true">
                            <i class="fa-solid {{ $icon }} text-lg sm:text-xl"></i>
                            <span class="mt-1.5 max-w-[4.5rem] text-[9px] leading-tight tracking-wider">{{ __($stamp) }}</span>
                        </span>

                        <p class="ck-eyebrow">{{ __('b291ba87-8e70-47f5-b59b-97c8fe456c4d') }}</p>
                        <p class="mt-2 font-display text-7xl font-bold leading-none tracking-tight text-rose-500 sm:text-8xl" aria-hidden="true">{{ $code }}</p>
                        <p class="mt-4 -rotate-1 pr-20 font-hand text-3xl leading-none text-ink/70 sm:pr-0">{{ __($hand) }}</p>
                        <h1 id="error-title" class="ck-heading mt-2 text-2xl sm:text-3xl">
                            <span class="sr-only">{{ __('cc5112df-657c-4138-9192-b9d09e76a8e9') }} {{ $code }}: </span>{{ __($heading) }}
                        </h1>
                        <p class="mt-3 max-w-lg text-sm leading-relaxed text-ink/65 sm:text-base">{{ __($desc) }}</p>

                        @if ($message !== '' && $message !== $title)
                            <p class="mt-3 inline-flex items-start gap-2 rounded-xl bg-paper-200/70 px-3 py-2 text-xs font-semibold text-ink/70">
                                <i class="fa-solid fa-circle-info mt-0.5 text-ink/40" aria-hidden="true"></i> {{ $message }}
                            </p>
                        @endif

                        @if ($retryAfter)
                            <p class="mt-4 flex items-center gap-2 text-sm font-semibold text-amber-700" role="status" aria-live="polite">
                                <i class="fa-regular fa-clock" aria-hidden="true"></i>
                                <span data-retry-text>{{ __('c778af47-dd27-4c37-9854-0b91fe3b1a94') }} <strong data-retry-count>{{ $retryAfter }}</strong>s</span>
                            </p>
                        @endif

                        {{-- Hành động --}}
                        <div class="mt-7 flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                            @if ($primary === 'login')
                                <a href="{{ route('login') }}" class="{{ $btnPrimary }}"><i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> {{ __('286d957a-ed7c-4c73-9bbb-2c23641a427c') }}</a>
                            @elseif ($primary === 'reload')
                                <button type="button" data-reload class="{{ $btnPrimary }}" @if($retryAfter) disabled @endif>
                                    <i class="fa-solid fa-rotate-right" aria-hidden="true"></i> {{ __('f8a7c4ea-3553-4b7e-909e-65b74b133e01') }}
                                </button>
                            @elseif ($primary === 'back')
                                <button type="button" data-back class="{{ $btnPrimary }}"><i class="fa-solid fa-arrow-rotate-left" aria-hidden="true"></i> {{ __('0d95b03e-fcb7-4f6e-83e6-e3ad82fa8c24') }}</button>
                            @endif

                            <a href="{{ url('/') }}" class="{{ $primary === 'home' ? $btnPrimary : $btnGhost }}"><i class="fa-solid fa-house" aria-hidden="true"></i> {{ __('82970190-6ba5-4683-b45a-9a65176b5da4') }}</a>

                            @if ($primary !== 'back')
                                <button type="button" data-back hidden class="{{ $btnGhost }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> {{ __('26929484-0519-4cfa-bc3c-cb7b46bd0436') }}</button>
                            @endif

                            @if (in_array($code, ['403']) && $isGuest)
                                <a href="{{ route('login') }}" class="{{ $btnGhost }}"><i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> {{ __('286d957a-ed7c-4c73-9bbb-2c23641a427c') }}</a>
                            @endif
                        </div>

                        @if (in_array($code, ['404', '403', '401', '402']))
                            <nav class="mt-7 border-t-2 border-dashed border-ink/10 pt-5" aria-label="{{ __('2d0d5ebc-3a57-40e6-afe6-88b38df1777d') }}">
                                <p class="font-hand text-2xl text-ink/60">{{ __('2d0d5ebc-3a57-40e6-afe6-88b38df1777d') }}</p>
                                <ul class="mt-2 flex flex-wrap gap-2">
                                    @foreach ([
                                        ['place.index', 'fa-camera-retro', '283c240c-f1f5-433d-9955-845b2f3a334a', 'text-rose-500'],
                                        ['itinerary.index', 'fa-route', 'e9c655db-c980-49b6-9284-c71b1422e5c4', 'text-stamp-teal'],
                                        ['hotel.index', 'fa-bed', '23a5986e-8e8e-4b7a-983d-86b501cb5ba8', 'text-amber-500'],
                                    ] as [$routeName, $linkIcon, $label, $tone])
                                        @if (Route::has($routeName))
                                            <li>
                                                <a href="{{ route($routeName) }}" class="ck-focus inline-flex items-center gap-2 rounded-full bg-paper-50 px-3.5 py-2 text-xs font-bold text-ink ring-1 ring-ink/10 transition hover:ring-rose-300">
                                                    <i class="fa-solid {{ $linkIcon }} {{ $tone }}" aria-hidden="true"></i> {{ __($label) }}
                                                </a>
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                            </nav>
                        @endif
                    </div>

                    {{-- Đường xé vé --}}
                    <span class="ck-perforation mx-4 md:hidden" aria-hidden="true"></span>
                    <span class="ck-perforation-y my-4 hidden md:block" aria-hidden="true"></span>

                    {{-- Cuống vé --}}
                    <aside class="flex h-[9.5rem] shrink-0 flex-col justify-between bg-paper-50 px-6 py-5 sm:px-10 md:h-auto md:w-60 md:px-6 md:py-10" aria-hidden="true">
                        <div class="grid grid-cols-3 gap-3 md:grid-cols-1 md:gap-4">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-ink/40">{{ __('9eaab0f3-096d-4f62-829c-1a20e8b3f287') }}</p>
                                <p class="truncate font-display text-lg font-semibold">{{ __('9e49d037-a271-4316-b528-c3140b61e10e') }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-ink/40">{{ __('ac298904-ab90-453c-acbb-a22d75ba4c61') }}</p>
                                <p class="font-display text-lg font-semibold text-rose-500">???</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-ink/40">{{ __('6525b3af-fb63-4825-a16c-af9a4c54d36e') }}</p>
                                <p class="font-display text-lg font-semibold">{{ $code }}</p>
                            </div>
                        </div>
                        <div>
                            <div class="ck-barcode h-9 text-ink/80"></div>
                            <p class="mt-1 font-mono text-[10px] tracking-[0.3em] text-ink/40">CKN-{{ $code }}-{{ now()->format('dmy') }}</p>
                        </div>
                    </aside>
                </div>
            </article>

            <p class="mt-8 text-center text-xs text-ink/40">&copy; {{ date('Y') }} CheckinNao</p>
        </main>

        <script>
            (function () {
                // Nút "Quay lại": chỉ hiện khi có trang trước để quay về
                var canGoBack = window.history.length > 1 || document.referrer !== '';
                document.querySelectorAll('[data-back]').forEach(function (b) {
                    if (canGoBack) { b.hidden = false; } else if (b.hasAttribute('hidden')) { return; }
                    b.addEventListener('click', function () { canGoBack ? history.back() : (location.href = '/'); });
                });
                document.querySelectorAll('[data-reload]').forEach(function (b) {
                    b.addEventListener('click', function () { b.disabled = true; location.reload(); });
                });

                // Đếm ngược Retry-After rồi mở khoá nút tải lại
                var count = document.querySelector('[data-retry-count]');
                if (!count) return;
                var left = parseInt(count.textContent, 10);
                var timer = setInterval(function () {
                    left -= 1;
                    if (left > 0) { count.textContent = left; return; }
                    clearInterval(timer);
                    var text = document.querySelector('[data-retry-text]');
                    if (text) text.textContent = @json(__('0abfbb67-ac96-454f-bf3b-b990878f90bb'));
                    document.querySelectorAll('[data-reload]').forEach(function (b) { b.disabled = false; });
                }, 1000);
            })();
        </script>
    </body>
</html>
