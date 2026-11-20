<?php

namespace App\Jobs;

use App\Models\Place;
use App\Services\Map\Geocoding\GeocodingException;
use App\Services\Map\PlaceGeocodingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

/**
 * Geocode một địa điểm trong nền. Mỗi địa điểm chỉ có một job trong hàng đợi tại một thời điểm.
 * Vượt hạn mức / timeout → trả lại hàng đợi theo thời gian chờ (giới hạn số lần thử).
 */
class GeocodePlace implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 5;

    public int $timeout = 60;

    public int $uniqueFor = 3600;

    public function __construct(public readonly string $placeId)
    {
        $this->onQueue('geocoding');
    }

    public function uniqueId(): string
    {
        return $this->placeId;
    }

    public function handle(PlaceGeocodingService $geocoding): void
    {
        $place = Place::find($this->placeId);

        if (! $place) {
            return;
        }

        try {
            $result = $geocoding->geocode($place);
            Log::info('Geocoding địa điểm', ['place' => $place->id, 'result' => $result]);
        } catch (GeocodingException $e) {
            Log::warning('Geocoding tạm thời thất bại', ['place' => $place->id, 'error' => $e->getMessage()]);
            $this->release(max(1, $e->retryAfter ?? 60));
        }
    }
}
