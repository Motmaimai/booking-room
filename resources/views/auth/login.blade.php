<x-guest-layout>
    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12 relative overflow-hidden bg-[#070a13]">

        <div class="absolute top-[-10%] left-[-10%] w-[500px] h-[500px] rounded-full bg-[#5f5cf0]/10 blur-[120px] pointer-events-none"></div>
        <div class="absolute bottom-[-10%] right-[20%] w-[600px] h-[600px] rounded-full bg-rose-500/10 blur-[150px] pointer-events-none"></div>

        <div class="hidden lg:flex lg:col-span-7 relative flex-col justify-between p-12 overflow-hidden border-r border-white/5">
            <div class="absolute inset-0 bg-gradient-to-br from-[#070a13]/90 via-[#070a13]/40 to-transparent z-10"></div>

            <img src="/images/banner-login.jpg"
                 alt="Vietnam Travel"
                 class="absolute inset-0 w-full h-full object-cover opacity-60 scale-105 animate-[pulse_8s_infinite_alternate]">

            <div class="relative z-20 flex items-center gap-3">
                <a href="/" class="flex items-center gap-2 group">
                    <span class="text-2xl font-black tracking-wider text-white bg-clip-text">
                        Checkin<span class="text-transparent bg-clip-text bg-gradient-to-r from-[#5f5cf0] to-rose-500 bg-rose-500 px-2 py-0.5 rounded-xl ml-1 text-sm uppercase">Nào</span>
                    </span>
                </a>
            </div>

            <div class="relative z-20 max-w-xl space-y-6 mt-auto">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/5 border border-white/10 backdrop-blur-md">
                    <span class="w-2 h-2 rounded-full bg-rose-500 animate-ping"></span>
                    <span class="text-xs font-bold text-rose-300 uppercase tracking-widest">{{ __('2a81d495-34f4-48f4-bc5c-3750251b2837') }}</span>
                </div>

                <h1 class="text-4xl xl:text-5xl font-black text-white leading-[1.15] tracking-tight">
                    {{ __('9d296db9-bb97-4501-995f-2d2f500d1797') }} <br>
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#7b79ff] via-pink-400 to-rose-400 drop-shadow-[0_4px_15px_rgba(123,121,255,0.3)]">
                        {{ __('ef323328-864b-4dec-b49d-3ef89ce98da2') }}
                    </span> {{ __('c345da80-00b7-4ae6-845e-ce1509f16d9e') }}
                </h1>

                <p class="text-slate-300 text-sm leading-relaxed font-medium">
                    {{ __('4adf4cf8-4c42-4e39-a64d-7d8b3ff3198e') }}
                </p>

                <div class="grid grid-cols-3 gap-4 pt-4 border-t border-white/10">
                    <div>
                        <p class="text-2xl font-black text-white">63</p>
                        <p class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">{{ __('ae491d94-8400-4571-b467-f40a9eedf2cd') }}</p>
                    </div>
                    <div>
                        <p class="text-2xl font-black text-[#7b79ff]">10k+</p>
                        <p class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">{{ __('d43d296a-b64e-478e-aa91-fea7a450cdf2') }}</p>
                    </div>
                    <div>
                        <p class="text-2xl font-black text-rose-400">100%</p>
                        <p class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">{{ __('19649614-9dbe-4edf-9bea-60cedbbb7b96') }}</p>
                    </div>
                </div>
            </div>

            <p class="relative z-20 text-xs text-slate-500 font-medium">
                &copy; {{ date('Y') }} {{ __('6e80039f-525c-4340-99e5-24f86b9f59a3') }}
            </p>
        </div>

        <div class="col-span-1 lg:col-span-5 flex flex-col justify-center p-6 md:p-12 xl:p-16 relative z-20">

            <div class="w-full max-w-md mx-auto bg-[#111827]/40 backdrop-blur-2xl border border-white/10 rounded-[32px] p-8 md:p-10 shadow-[0_25px_50px_-12px_rgba(0,0,0,0.5)] relative group">

                <div class="absolute inset-0 rounded-[32px] border border-gradient-to-r from-[#5f5cf0]/30 to-transparent pointer-events-none transition-all duration-500 group-hover:border-rose-500/20"></div>

                <div class="mb-8 text-center lg:text-left">
                    <h2 class="text-2xl font-black text-white tracking-tight flex items-center justify-center lg:justify-start gap-2">
                        <span>{{ __('c8647253-6216-41b3-a2a5-37a21c86b5e8') }}</span> 👋
                    </h2>
                    <p class="text-sm text-slate-400 mt-1.5 font-medium">{{ __('6260b6bb-bc20-47cd-88c1-9d6981eed604') }}</p>
                </div>

                <x-auth-session-status class="mb-4 text-xs" :status="session('status')" />

                <form method="POST" action="{{ route('login') }}" class="space-y-5">
                    @csrf

                    <div class="space-y-1.5">
                        <x-input-label for="email" class="text-xs font-bold uppercase tracking-wider text-slate-300" :value="__('bc56693f-e97f-4fe1-89b5-05df4364e774')" />
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500 text-sm pointer-events-none">✉️</span>
                            <input id="email"
                                   type="email"
                                   name="email"
                                   value="{{ old('email') }}"
                                   required
                                   autofocus
                                   placeholder="name@example.com"
                                   class="block w-full pl-10 pr-4 py-3 bg-slate-950/60 border border-white/10 rounded-xl text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-[#7b79ff]/50 focus:border-[#7b79ff] transition-all"
                                   autocomplete="username">
                        </div>
                        <x-input-error :messages="$errors->get('email')" class="mt-1 text-xs text-rose-400" />
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <x-input-label for="password" class="text-xs font-bold uppercase tracking-wider text-slate-300" :value="__('cbfce036-0db7-4eae-8e8f-a4a9649afba4')" />
                            @if (Route::has('password.request'))
                                <a class="text-xs font-semibold text-[#7b79ff] hover:text-rose-400 transition-colors" href="{{ route('password.request') }}">
                                    {{ __('fa8eff30-d160-410d-981f-e5e17c39c80a') }}
                                </a>
                            @endif
                        </div>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500 text-sm pointer-events-none">🔒</span>
                            <input id="password"
                                   type="password"
                                   name="password"
                                   required
                                   placeholder="••••••••"
                                   class="block w-full pl-10 pr-4 py-3 bg-slate-950/60 border border-white/10 rounded-xl text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-[#7b79ff]/50 focus:border-[#7b79ff] transition-all"
                                   autocomplete="current-password">
                        </div>
                        <x-input-error :messages="$errors->get('password')" class="mt-1 text-xs text-rose-400" />
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <label for="remember_me" class="inline-flex items-center cursor-pointer select-none">
                            <input id="remember_me" type="checkbox" class="rounded border-white/10 bg-slate-950/80 text-[#7b79ff] shadow-sm focus:ring-[#7b79ff] focus:ring-offset-0 w-4 h-4 cursor-pointer" name="remember">
                            <span class="ms-2 text-xs font-semibold text-slate-400 hover:text-slate-300 transition-colors">{{ __('becfb09e-c0f3-465b-bcda-b7dc81c918e5') }}</span>
                        </label>
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="w-full relative group/btn overflow-hidden bg-gradient-to-r from-[#5f5cf0] to-[#7b79ff] hover:from-[#7b79ff] hover:to-rose-500 text-white font-bold py-3 px-4 rounded-xl text-sm transition-all duration-300 shadow-lg shadow-[#5f5cf0]/20 hover:shadow-rose-500/20 active:scale-[0.98]">
                            <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent -translate-x-full group-hover/btn:animate-[shimmer_1.5s_infinite]"></div>
                            <span class="relative z-10 flex items-center justify-center gap-2">
                                {{ __('3e4ce300-9d41-464d-9186-88ca516666b1') }} 🚀
                            </span>
                        </button>
                    </div>

                    <div class="text-center pt-4 border-t border-white/5 mt-4">
                        <p class="text-xs font-medium text-slate-400">
                            {{ __('71fd8382-5a1c-4404-aafd-7d4f201ebc0a') }}
                            <a class="font-bold text-[#7b79ff] hover:text-rose-400 transition-colors underline underline-offset-4 ml-1" href="{{ route('register') }}">
                                {{ __('5169087f-26c2-4ed3-af8d-2e6bf6fceedf') }}
                            </a>
                        </p>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <style>
        @keyframes shimmer {
            100% { transform: translateX(100%); }
        }
    </style>
</x-guest-layout>
