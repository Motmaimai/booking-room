<section class="relative overflow-hidden bg-[#111827]/40 backdrop-blur-2xl border border-white/10 rounded-[32px] p-6 md:p-8 shadow-2xl">

    <div class="absolute -right-24 -bottom-24 w-64 h-64 bg-rose-600/10 rounded-full blur-3xl pointer-events-none"></div>

    <header class="mb-8 pb-6 border-b border-white/5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-black text-white tracking-tight flex items-center gap-2">
                <span>{{ __('27d7d462-21a5-46b9-ba85-fefa84e415ca') }}</span> 🚨
            </h2>
            <p class="mt-1 text-xs text-slate-400 font-medium">
                {{ __('913e0a43-449c-48f7-b65c-8a6780a8d949') }}
            </p>
        </div>

        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-400 text-xs font-bold uppercase tracking-wider self-start sm:self-center">
            ⚠️ {{ __('18bf8c02-3832-4a49-b519-9f889a436681') }}
        </div>
    </header>

    <div class="space-y-4">
        <p class="text-xs text-slate-400 leading-relaxed max-w-xl">
            {{ __('5f6eddfe-d4e2-44a1-9efc-609e91026119') }}
        </p>

        <button type="button"
                x-data=""
                x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
                class="bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/30 text-rose-400 hover:text-rose-500 font-bold py-2.5 px-6 rounded-xl text-xs transition-all duration-300 active:scale-[0.98] uppercase tracking-wider">
            {{ __('9252e0c1-637a-4957-8181-2d01c27f468e') }} 💥
        </button>
    </div>
</section>
<x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
    <form method="post" action="{{ route('profile.destroy') }}" class="p-6 md:p-8 bg-[#0b0f19] border border-white/10 rounded-[24px] relative overflow-hidden">

        <div class="absolute -right-16 -top-16 w-48 h-48 bg-rose-500/10 rounded-full blur-2xl pointer-events-none"></div>

        <h2 class="text-lg font-black text-white tracking-tight flex items-center gap-2">
            {{ __('ce69f946-f66d-413e-a5f9-e91304690b04') }} 🤔
        </h2>

        <p class="mt-3 text-xs text-slate-400 leading-relaxed">
            {{ __('014b6dc1-2213-4391-8f69-ef48279cca39') }}
        </p>

        <div class="mt-6 space-y-1.5">
            <label for="password" class="text-xs font-bold uppercase tracking-wider text-slate-300">{{ __('a6349dc8-beb0-4c2d-a31c-d37125f4b623') }}</label>
            <div class="relative">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500 text-sm pointer-events-none">🔒</span>
                <input id="password"
                        name="password"
                        type="password"
                        placeholder="{{ __('e86bb257-e3e6-4ade-bf81-4920a425136b') }}"
                        class="block w-full md:w-3/4 pl-10 pr-4 py-2.5 bg-slate-950/60 border border-white/10 rounded-xl text-sm text-white focus:outline-none focus:ring-2 focus:ring-rose-500/50 focus:border-rose-500 transition-all tracking-widest">
            </div>
            <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-1 text-xs text-rose-400" />
        </div>

        <div class="mt-8 pt-4 border-t border-white/5 flex justify-end gap-3">
            <button type="button"
                    x-on:click="$dispatch('close')"
                    class="bg-white/5 hover:bg-white/10 text-white text-xs font-bold py-2.5 px-5 rounded-xl border border-white/10 transition-colors uppercase tracking-wider">
                {{ __('d31152b6-0865-4f31-8b67-49be0a4fdc98') }} 🗺️
            </button>

            <button type="submit"
                    class="bg-gradient-to-r from-rose-600 to-red-700 hover:from-rose-700 hover:to-red-800 text-white font-bold py-2.5 px-5 rounded-xl text-xs transition-all duration-300 shadow-lg shadow-rose-600/20 uppercase tracking-wider">
                {{ __('501ec49e-552d-4983-a64d-30e24610d8cd') }} 🔥
            </button>
        </div>
    </form>
</x-modal>
