<?php

use Livewire\Component;
use Illuminate\Support\Facades\Http;

new class extends Component
{
    public $lat;
    public $lon;
    public $cityName;
    public $weatherData;
    public $errorMessage;
    public $interactiveMessage = '';

    protected $listeners = ['updateCoordinates' => 'getWeather'];

    public function getWeather($lat, $lon)
    {
        $this->lat = $lat;
        $this->lon = $lon;

        $apiKey = env('OPENWEATHER_API_KEY');

        try {
            $response = Http::get("https://api.openweathermap.org/data/2.5/weather", [
                'lat' => $this->lat,
                'lon' => $this->lon,
                'appid' => $apiKey,
                'units' => 'metric',
                'lang' => 'vi'
            ]);

            if ($response->successful()) {
                $this->weatherData = $response->json();
                $this->cityName = $this->weatherData['name'] ?? null;

                $this->generateInteractiveMessage();
            } else {
                $this->errorMessage = "Không thể lấy thông tin thời tiết.";
            }
        } catch (\Exception $e) {
            $this->errorMessage = "Lỗi kết nối API.";
        }
    }

    private function generateInteractiveMessage()
    {
        if (!isset($this->weatherData['weather'][0])) return;

        $weatherId = $this->weatherData['weather'][0]['id'];
        $temp = $this->weatherData['main']['temp'];
        $location = $this->cityName ?? 'đây';

        if ($weatherId >= 200 && $weatherId < 600) {
            $this->interactiveMessage = "Nay {$location} trời mưa đó bro, nhớ mang theo ô nha! 🌧️";
        } elseif ($weatherId == 800) {
            if ($temp >= 32) {
                $this->interactiveMessage = "{$location} nắng gắt quá bro ơi, ra đường nhớ thoa kem chống nắng nhé! ☀️";
            } else {
                $this->interactiveMessage = "{$location} nắng đẹp nek, tranh thủ đi đâu chơi đi bro! 🌤️";
            }
        } elseif ($temp < 20) {
            $this->interactiveMessage = "Hôm nay {$location} lạnh phết đấy, ấm áp vào nha bro! 🧥";
        } else {
            $this->interactiveMessage = "Một ngày thời tiết rất mát mẻ và dễ chịu ở {$location} 🍃";
        }
    }
};
?>

<div x-data="{
        geoError: '',
        init() {
            if (!navigator.geolocation) {
                this.geoError = 'Trình duyệt không hỗ trợ Geolocation.';
                return;
            }
            navigator.geolocation.getCurrentPosition(
                (position) => $wire.call('getWeather', position.coords.latitude, position.coords.longitude),
                () => { this.geoError = 'Bạn đã từ chối quyền truy cập vị trí.'; }
            );
        }
    }"
    class="relative flex w-full flex-col overflow-hidden rounded-3xl bg-white text-left shadow-[0_18px_40px_-22px_rgba(20,33,61,0.35)] ring-1 ring-ink/5">

    {{-- cuống vé --}}
    <div class="flex items-center justify-between gap-3 bg-gradient-to-r from-sky-500 to-stamp-teal px-5 py-3.5 text-white">
        <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.2em]">
            <i class="fa-solid fa-cloud-sun" aria-hidden="true"></i> Vibe Thời Tiết Hôm Nay
        </p>
        <span class="text-[10px] font-mono opacity-80">{{ now()->format('d.m.Y') }}</span>
    </div>
    <div class="ck-perforation" aria-hidden="true"></div>

    <div class="flex flex-1 flex-col p-5" aria-live="polite">
        @if ($errorMessage)
            <div class="flex flex-1 flex-col items-center justify-center gap-3 py-4 text-center">
                <img src="{{ asset('images/default/error-weather.png') }}" alt="" class="h-28 w-28 object-contain drop-shadow-lg">
                <p class="text-[11px] font-bold uppercase tracking-widest text-rose-500">AI System Error</p>
                <p class="text-xs font-medium text-rose-500">{{ $errorMessage }}</p>
            </div>
        @elseif (!$weatherData)
            <div class="flex flex-1 flex-col items-center justify-center gap-3 py-4 text-center">
                <div class="relative flex h-32 w-32 items-center justify-center">
                    <div x-show="!geoError" class="absolute inset-3 rounded-full bg-sky-400/15 motion-safe:animate-ping"></div>
                    <img src="{{ asset('images/default/loading-weather.png') }}" alt=""
                         class="relative h-28 w-28 object-contain drop-shadow-lg"
                         :class="geoError ? 'grayscale opacity-70' : 'motion-safe:animate-bounce'">
                </div>
                <p class="text-[11px] font-bold uppercase tracking-widest text-stamp-teal">AI System</p>
                <p x-show="!geoError" class="text-xs italic text-ink/50 motion-safe:animate-pulse">Đang định vị vệ tinh và dò tọa độ...</p>
                <p x-show="geoError" x-cloak class="flex items-center gap-1.5 text-xs font-medium text-rose-500" style="display: none;">
                    <i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i> <span x-text="geoError"></span>
                </p>
            </div>
        @else
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-ink/40">{{ __('f2602de7-2dfe-4965-a616-e7ef33d490de') }}</p>
                    <h3 class="font-display text-2xl font-semibold text-ink truncate">{{ $cityName ?? $weatherData['name'] }}</h3>
                    <p class="text-xs font-medium capitalize text-ink/60">{{ $weatherData['weather'][0]['description'] }}</p>
                </div>
                <div class="flex items-center">
                    <img src="https://openweathermap.org/img/wn/{{ $weatherData['weather'][0]['icon'] }}@2x.png" alt="{{ $weatherData['weather'][0]['description'] }}" class="h-14 w-14 drop-shadow-md">
                    <span class="font-display text-4xl font-semibold text-ink">{{ round($weatherData['main']['temp']) }}°</span>
                </div>
            </div>

            @if ($interactiveMessage)
                <p class="mt-4 font-hand text-xl leading-snug text-rose-600">“{{ $interactiveMessage }}”</p>
            @endif

            <div class="mt-auto grid grid-cols-2 gap-2 pt-5 text-xs font-semibold text-ink/60">
                <span class="rounded-xl bg-paper-100 px-3 py-2">💧 Độ ẩm: {{ $weatherData['main']['humidity'] }}%</span>
                <span class="rounded-xl bg-paper-100 px-3 py-2">💨 Gió: {{ $weatherData['wind']['speed'] }} m/s</span>
            </div>
        @endif
    </div>
</div>
