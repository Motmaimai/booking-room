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

<div class="p-4 md:p-6 w-full bg-white dark:bg-neutral-900 rounded-2xl md:rounded-3xl shadow-xl border border-rose-100 dark:border-rose-900/30 max-w-sm mx-auto text-center transition-all duration-300">
    <div class="inline-flex items-center gap-1.5 px-3 py-1 mb-3 bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800/50 rounded-full shadow-2xs">
        <span class="flex h-2 w-2 rounded-full bg-rose-500 animate-ping"></span>
        <h3 class="text-[11px] md:text-xs font-bold uppercase tracking-wider text-rose-600 dark:text-rose-300">Vibe Thời Tiết Hôm Nay</h3>
    </div>

    @if ($errorMessage)
        <div class="py-4 flex flex-col items-center justify-center gap-3 min-h-[200px]">
            <div class="relative flex items-center justify-center w-40 h-40 md:w-48 md:h-48">
                <div class="absolute inset-2 rounded-full bg-rose-500/15 animate-ping"></div>
                <div class="absolute inset-0 rounded-full bg-rose-500/10 animate-pulse"></div>

                <img src="./images/default/error-weather.png" alt="Error AI Agent" class="relative w-32 h-32 md:w-40 md:h-40 object-contain filter drop-shadow-lg animate-bounce">
            </div>

            <div class="flex flex-col items-center gap-1">
                <span class="text-[11px] font-bold tracking-widest text-rose-500 uppercase">AI System Error</span>
                <p class="text-rose-500 text-xs font-medium text-center px-4">{{ $errorMessage }}</p>
            </div>
        </div>
    @else
        <div x-show="!$wire.weatherData" class="py-4 flex flex-col items-center justify-center gap-3 min-h-[200px]">
            <div class="relative flex items-center justify-center w-40 h-40 md:w-48 md:h-48">
                <div class="absolute inset-2 rounded-full bg-rose-500/15 animate-ping"></div>
                <div class="absolute inset-0 rounded-full bg-rose-500/10 animate-pulse"></div>

                <img src="./images/default/loading-weather.png" alt="Loading AI Agent" class="relative w-32 h-32 md:w-40 md:h-40 object-contain filter drop-shadow-lg animate-bounce">
            </div>

            <div class="flex flex-col items-center gap-1">
                <span class="text-[11px] font-bold tracking-widest text-rose-500 uppercase">AI System</span>
                <div id="weather-status">
                    <p class="text-neutral-500 dark:text-neutral-400 text-xs italic animate-pulse">Đang định vị vệ tinh và dò tọa độ...</p>
                </div>
            </div>
        </div>
    @endif

    @if ($weatherData)
        <div class="mt-1">
            @if ($interactiveMessage)
                <div class="mb-3.5 p-3 bg-rose-50/80 dark:bg-rose-950/40 border border-rose-100 dark:border-rose-900/50 rounded-xl text-rose-700 dark:text-rose-200 text-xs md:text-sm font-medium shadow-2xs leading-relaxed">
                    💬 "{{ $interactiveMessage }}"
                </div>
            @endif

            <h4 class="text-lg md:text-xl font-extrabold text-neutral-800 dark:text-neutral-100 tracking-tight">{{ $cityName ?? $weatherData['name'] }}</h4>

            <div class="flex justify-center items-center my-1.5">
                <img src="https://openweathermap.org/img/wn/{{ $weatherData['weather'][0]['icon'] }}@2x.png" alt="Icon thời tiết" class="w-14 h-14 md:w-16 md:h-16 drop-shadow-md">
                <span class="text-2xl md:text-3xl font-black text-rose-600 dark:text-rose-400">{{ round($weatherData['main']['temp']) }}°C</span>
            </div>

            <p class="capitalize text-neutral-600 dark:text-neutral-400 text-xs md:text-sm font-medium">{{ $weatherData['weather'][0]['description'] }}</p>

            <div class="grid grid-cols-2 gap-2 mt-4 pt-3.5 border-t border-neutral-100 dark:border-neutral-800 text-[11px] md:text-xs font-semibold text-neutral-500 dark:text-neutral-400">
                <span class="bg-neutral-50 dark:bg-neutral-800/60 py-2 rounded-xl border border-neutral-100 dark:border-neutral-800">💧 Độ ẩm: {{ $weatherData['main']['humidity'] }}%</span>
                <span class="bg-neutral-50 dark:bg-neutral-800/60 py-2 rounded-xl border border-neutral-100 dark:border-neutral-800">💨 Gió: {{ $weatherData['wind']['speed'] }} m/s</span>
            </div>
        </div>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function (position) {
                    const lat = position.coords.latitude;
                    const lon = position.coords.longitude;

                    @this.call('getWeather', lat, lon);

                }, function (error) {
                    const statusEl = document.getElementById('weather-status');
                    if(statusEl) {
                        statusEl.innerHTML = '<p class="text-rose-500 text-xs">Bạn đã từ chối quyền truy cập vị trí.</p>';
                    }
                });
            } else {
                const statusEl = document.getElementById('weather-status');
                if(statusEl) {
                    statusEl.innerHTML = '<p class="text-rose-500 text-xs">Trình duyệt không hỗ trợ Geolocation.</p>';
                }
            }
        });
    </script>
</div>
