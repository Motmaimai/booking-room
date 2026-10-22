<x-guest-layout>
    @php
        $field = 'block w-full border-0 border-b-2 border-dashed bg-transparent px-1 pb-1.5 pt-1 text-base text-ink placeholder:font-hand placeholder:text-xl placeholder:text-ink/30 focus:border-solid focus:border-rose-500 focus:ring-0';
        $border = fn ($name) => $errors->has($name) ? 'border-rose-400' : 'border-ink/25';
        $hotelFields = ['hotel_name', 'hotel_phone', 'city', 'address'];
        // Giữ vai trò đã chọn khi form bị trả về do lỗi; cho phép mở sẵn form đối tác qua ?role=hotel_owner
        $initialRole = old('role', request('role'));
        if (!in_array($initialRole, ['user', 'hotel_owner'], true)) {
            $initialRole = $errors->hasAny($hotelFields) ? 'hotel_owner' : 'user';
        }
        $generalErrors = collect($errors->getMessages())->except(array_merge(['name', 'email', 'password', 'role'], $hotelFields))->flatten();
    @endphp

    <x-auth.shell banner="/images/banner-register.jpg" caption="{{ __('3308c60f-5be7-4d2a-ba23-7ddca16cdb07') }}" width="max-w-xl">
        <x-slot:aside>
            <div class="relative mt-8 grid grid-cols-2 gap-5">
                <div class="-rotate-2 bg-white/90 px-5 py-4 shadow-md">
                    <p class="font-hand text-2xl text-rose-500">{{ __('c37b98b3-4aad-4480-b198-b67af73dfb2d') }}</p>
                    <p class="mt-1 text-sm leading-relaxed text-ink/70">{{ __('3c0496be-13e3-4a9a-a05e-9d349599f232') }}</p>
                </div>
                <div class="rotate-2 bg-amber-100 px-5 py-4 shadow-md">
                    <p class="font-hand text-2xl text-amber-800">{{ __('e298bceb-7c1e-43b9-949f-c5f6e033ce35') }}</p>
                    <p class="mt-1 text-sm leading-relaxed text-amber-900/80">{{ __('c7a76dde-72df-44b4-a0f7-b87ab5e6d6da') }}</p>
                </div>
            </div>
        </x-slot:aside>

        <div class="relative" x-data="{
                role: @js($initialRole),
                submitting: false,
                show: false,
                pw: '',
                pw2: '',
            }">
            <p class="font-hand text-3xl leading-none text-rose-500 -rotate-1">{{ __('4dbe1fdf-84b3-466b-a5a2-bb6789522337') }}</p>
            <h1 class="ck-heading mt-2 text-3xl">{{ __('8ed482fb-7952-4797-969e-be81bae22b5f') }}</h1>
            <p class="mt-2 text-sm text-ink/60">{{ __('2319d2b2-d0a7-499b-9fa6-5d2817c45f7e') }}</p>

            @if ($generalErrors->isNotEmpty())
                <p class="mt-5 flex items-start gap-2 rounded-xl bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700 ring-1 ring-rose-200" role="alert">
                    <i class="fa-solid fa-circle-exclamation mt-0.5" aria-hidden="true"></i> {{ $generalErrors->first() }}
                </p>
            @elseif ($errors->any())
                <p class="mt-5 flex items-start gap-2 rounded-xl bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700 ring-1 ring-rose-200" role="alert">
                    <i class="fa-solid fa-circle-exclamation mt-0.5" aria-hidden="true"></i> {{ __('17fd7e22-4222-4644-a7a1-2906b93a7328') }}
                </p>
            @endif

            <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-6" x-on:submit="submitting = true">
                @csrf

                {{-- 01 · Chọn vai trò --}}
                <fieldset>
                    <legend class="font-hand text-2xl text-ink/75">01 · {{ __('3cc99cbe-3a2e-4638-9884-fb4dcd0b136c') }}</legend>
                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach([
                            ['user', 'fa-camera-retro', '9bd35311-06ea-4d15-a8fa-74dbaa864354', 'da0027d8-d9d4-4635-8fbd-ea273f2409b7', 'text-rose-500', 'peer-checked:border-rose-500 peer-checked:bg-rose-50', '-rotate-1'],
                            ['hotel_owner', 'fa-hotel', '7efce05b-fe54-4d0c-9e1a-3d5b36bf2c51', 'd8166549-a4db-488d-85c7-9850f53587b1', 'text-amber-600', 'peer-checked:border-amber-500 peer-checked:bg-amber-50', 'rotate-1'],
                        ] as [$value, $icon, $titleKey, $descKey, $iconTone, $checkedTone, $tilt])
                            <label class="relative block cursor-pointer">
                                <input type="radio" name="role" value="{{ $value }}" x-model="role" class="peer sr-only" @checked($initialRole === $value)>
                                <span class="block rounded-2xl border-2 border-dashed border-ink/20 bg-white/70 px-4 py-3 transition hover:border-ink/40 peer-focus-visible:ring-2 peer-focus-visible:ring-rose-500 {{ $checkedTone }} {{ $tilt }}">
                                    <span class="flex items-center gap-3">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white shadow-sm ring-1 ring-ink/10 {{ $iconTone }}" aria-hidden="true"><i class="fa-solid {{ $icon }}"></i></span>
                                        <span class="min-w-0">
                                            <span class="block text-sm font-bold text-ink">{{ __($titleKey) }}</span>
                                            <span class="block text-xs leading-snug text-ink/55">{{ __($descKey) }}</span>
                                        </span>
                                    </span>
                                </span>
                                <span class="pointer-events-none absolute -right-1.5 -top-1.5 hidden h-6 w-6 items-center justify-center rounded-full bg-ink text-[10px] text-white shadow peer-checked:flex" aria-hidden="true"><i class="fa-solid fa-check"></i></span>
                            </label>
                        @endforeach
                    </div>
                    @error('role') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                </fieldset>

                {{-- 02 · Thông tin cá nhân --}}
                <div class="space-y-5">
                    <p class="font-hand text-2xl text-ink/75">02 · {{ __('46f3336f-1581-4197-8333-198c30613900') }}</p>
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="name" class="text-xs font-bold uppercase tracking-[0.14em] text-ink/50"
                                x-text="role === 'hotel_owner' ? @js(__('e117d965-6812-4e88-821e-407d8845c2d0')) : @js(__('375ed601-7241-4e25-8ab1-15f28684c91f'))">{{ __('375ed601-7241-4e25-8ab1-15f28684c91f') }}</label>
                            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" maxlength="255"
                                placeholder="{{ __('171c2d16-696b-4a3f-8c0e-694d1cae16b6') }}"
                                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                                class="{{ $field }} {{ $border('name') }}">
                            @error('name') <p id="name-error" class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="email" class="text-xs font-bold uppercase tracking-[0.14em] text-ink/50">{{ __('140a9768-e7e0-441e-b003-a1ba846eebcd') }}</label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" inputmode="email" maxlength="255"
                                placeholder="ban@vidu.com"
                                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                                class="{{ $field }} {{ $border('email') }}">
                            @error('email') <p id="email-error" class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- 03 · Thông tin chỗ nghỉ (chỉ cho đối tác) --}}
                <div x-show="role === 'hotel_owner'" x-transition.opacity @if($initialRole !== 'hotel_owner') style="display: none;" @endif
                    class="relative -mx-2 rotate-[0.4deg] bg-amber-100/90 px-4 pb-5 pt-6 shadow-md sm:-mx-4 sm:px-6">
                    <span class="ck-pin text-amber-500" aria-hidden="true"></span>
                    <p class="font-hand text-2xl text-amber-900">03 · {{ __('cd9c2c79-5a05-4d24-bb76-359673735533') }}</p>
                    <p class="text-xs text-amber-900/70">{{ __('47344792-bd2d-426d-9fbb-3a0d29d8e69c') }}</p>
                    <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="hotel_name" class="text-xs font-bold uppercase tracking-[0.14em] text-amber-900/60">{{ __('5de01782-82f2-41f2-bbd1-025aefd225d1') }}</label>
                            <input id="hotel_name" type="text" name="hotel_name" value="{{ old('hotel_name') }}" :required="role === 'hotel_owner'" :disabled="role !== 'hotel_owner'" autocomplete="organization" maxlength="255"
                                placeholder="{{ __('e67a462d-d7f8-40eb-b3da-61ee21c951bb') }}"
                                @error('hotel_name') aria-invalid="true" @enderror
                                class="{{ $field }} {{ $border('hotel_name') }}">
                            @error('hotel_name') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="hotel_phone" class="text-xs font-bold uppercase tracking-[0.14em] text-amber-900/60">{{ __('cc9de63c-ce7c-4ac9-aa54-601bdb0320ce') }}</label>
                            <input id="hotel_phone" type="tel" name="hotel_phone" value="{{ old('hotel_phone') }}" :required="role === 'hotel_owner'" :disabled="role !== 'hotel_owner'" autocomplete="tel" inputmode="tel" maxlength="20"
                                placeholder="09xx xxx xxx"
                                @error('hotel_phone') aria-invalid="true" @enderror
                                class="{{ $field }} {{ $border('hotel_phone') }}">
                            @error('hotel_phone') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="city" class="text-xs font-bold uppercase tracking-[0.14em] text-amber-900/60">{{ __('e6fe0e72-2c01-4185-bbbb-6e21a46c160a') }}</label>
                            <input id="city" type="text" name="city" value="{{ old('city') }}" :required="role === 'hotel_owner'" :disabled="role !== 'hotel_owner'" autocomplete="address-level1" maxlength="100"
                                placeholder="{{ __('f2a8ce55-bcde-48b0-8735-264b6caa307a') }}"
                                @error('city') aria-invalid="true" @enderror
                                class="{{ $field }} {{ $border('city') }}">
                            @error('city') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="address" class="text-xs font-bold uppercase tracking-[0.14em] text-amber-900/60">{{ __('5e8e29c6-59fd-4be8-91ef-32aee415e20c') }}</label>
                            <input id="address" type="text" name="address" value="{{ old('address') }}" :required="role === 'hotel_owner'" :disabled="role !== 'hotel_owner'" autocomplete="street-address" maxlength="255"
                                placeholder="{{ __('fcb5bd5a-5dc2-457b-a5a4-aca5861d3d8c') }}"
                                @error('address') aria-invalid="true" @enderror
                                class="{{ $field }} {{ $border('address') }}">
                            @error('address') <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- Mật khẩu --}}
                <div class="space-y-5">
                    <p class="font-hand text-2xl text-ink/75"><span x-text="role === 'hotel_owner' ? '04' : '03'">03</span> · {{ __('7e89dab0-245d-474b-9086-656a8197be8f') }}</p>
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="password" class="text-xs font-bold uppercase tracking-[0.14em] text-ink/50">{{ __('62e388d1-f8f1-4cb4-b059-4afa2e57dce3') }}</label>
                            <div class="relative">
                                <input id="password" :type="show ? 'text' : 'password'" type="password" name="password" required autocomplete="new-password" x-model="pw"
                                    placeholder="••••••••" aria-describedby="password-hint"
                                    @error('password') aria-invalid="true" @enderror
                                    class="{{ $field }} pr-10 {{ $border('password') }}">
                                <button type="button" x-on:click="show = !show" :aria-pressed="show.toString()" aria-label="{{ __('6d68a98f-4fb8-4ad7-acf5-82ac5066bd96') }}"
                                    class="ck-focus absolute bottom-1 right-0 flex h-8 w-8 items-center justify-center rounded-full text-ink/40 hover:text-rose-600">
                                    <i class="fa-regular" :class="show ? 'fa-eye-slash' : 'fa-eye'" aria-hidden="true"></i>
                                </button>
                            </div>
                            <p id="password-hint" class="mt-1 text-[11px]" :class="pw.length >= 8 ? 'text-emerald-600' : 'text-ink/45'">
                                <i class="fa-solid" :class="pw.length >= 8 ? 'fa-circle-check' : 'fa-circle-info'" aria-hidden="true"></i> {{ __('a3d496fa-d942-4839-a72e-6648340cccd2') }}
                            </p>
                        </div>
                        <div>
                            <label for="password_confirmation" class="text-xs font-bold uppercase tracking-[0.14em] text-ink/50">{{ __('872784d2-3007-400f-92be-d9de1fecc5e0') }}</label>
                            <input id="password_confirmation" :type="show ? 'text' : 'password'" type="password" name="password_confirmation" required autocomplete="new-password" x-model="pw2"
                                placeholder="••••••••" aria-describedby="password-match"
                                class="{{ $field }} {{ $border('password') }}">
                            <p id="password-match" class="mt-1 text-[11px]" x-show="pw2.length > 0" aria-live="polite"
                                :class="pw2 === pw ? 'text-emerald-600' : 'text-rose-600'">
                                <span x-show="pw2 === pw"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> {{ __('1eda9f14-8449-451a-a83d-21aea04b97cb') }}</span>
                                <span x-show="pw2 !== pw"><i class="fa-solid fa-circle-xmark" aria-hidden="true"></i> {{ __('98357dda-60ce-4285-bcc0-d943bb83a89f') }}</span>
                            </p>
                        </div>
                    </div>
                    @error('password') <p class="text-xs font-semibold text-rose-600">{{ $message }}</p> @enderror
                </div>

                <p class="text-xs leading-relaxed text-ink/55">
                    {{ __('265d5048-c583-4aea-abda-712d2b7191b2') }}
                    <a href="{{ route('site.terms') }}" target="_blank" class="font-semibold text-rose-600 underline decoration-rose-200 underline-offset-2">{{ __('940d6755-9790-428e-84aa-fdc0545857cf') }}</a>
                    {{ __('690a60ad-3227-4b9d-8a48-59f9a624d081') }}
                    <a href="{{ route('site.privacy') }}" target="_blank" class="font-semibold text-rose-600 underline decoration-rose-200 underline-offset-2">{{ __('7dac06e1-1383-4faa-a61a-8f8083e7f6f7') }}</a>.
                </p>

                <button type="submit" :disabled="submitting"
                    class="ck-focus flex w-full items-center justify-center gap-2 rounded-2xl py-3.5 text-sm font-bold text-white shadow-lg transition active:scale-[0.98] disabled:opacity-70"
                    :class="role === 'hotel_owner' ? 'bg-ink shadow-ink/20 hover:bg-ink/90' : 'bg-rose-500 shadow-rose-500/25 hover:bg-rose-600'">
                    <i class="fa-solid" :class="submitting ? 'fa-circle-notch animate-spin' : (role === 'hotel_owner' ? 'fa-handshake' : 'fa-ticket')" aria-hidden="true"></i>
                    <span x-text="role === 'hotel_owner' ? @js(__('977b4a2f-a6fb-4b50-9929-c7e1455b9722')) : @js(__('6fcf6fc1-44d2-401f-abc0-66178be0447f'))">{{ __('6fcf6fc1-44d2-401f-abc0-66178be0447f') }}</span>
                </button>
            </form>

            <p class="mt-7 border-t-2 border-dashed border-ink/15 pt-5 text-center text-sm text-ink/60">
                {{ __('8a182903-c788-4438-81f4-62156caa394d') }}
                <a href="{{ route('login') }}" class="ck-focus rounded font-bold text-rose-600 underline decoration-rose-200 underline-offset-2 hover:decoration-rose-500">{{ __('9dd5cbdd-f0bf-4f02-8865-1fb944a6f21f') }}</a>
            </p>
        </div>
    </x-auth.shell>
</x-guest-layout>
