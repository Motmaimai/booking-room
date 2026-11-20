<?php

namespace App\Console\Commands\Map;

use App\Jobs\GeocodePlace;
use App\Models\Place;
use App\Services\Map\PlaceGeocodingService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

class GeocodeMissingPlacesCommand extends Command
{
    protected $signature = 'places:geocode-missing
        {--limit= : Số địa điểm tối đa trong lượt chạy (mặc định GEOCODING_BATCH_LIMIT)}
        {--dry-run : Chỉ liệt kê, không gọi geocoding}';

    protected $description = 'Đưa địa điểm thiếu / sai tọa độ vào hàng đợi geocoding (giới hạn tần suất, không ghi đè vị trí đã xác minh)';

    public function handle(PlaceGeocodingService $geocoding): int
    {
        $limit = (int) ($this->option('limit') ?: config('maps.geocoding.batch_limit', 50));

        $places = self::candidates()->limit($limit)->get()->filter(fn (Place $p) => $geocoding->shouldProcess($p));

        if ($places->isEmpty()) {
            $this->info('Không có địa điểm nào cần geocode.');

            return self::SUCCESS;
        }

        foreach ($places as $place) {
            $this->line(($this->option('dry-run') ? '[dry-run] ' : '').$place->id.' — '.$place->title);

            if (! $this->option('dry-run')) {
                GeocodePlace::dispatch($place->id);
            }
        }

        $this->info(($this->option('dry-run') ? 'Sẽ xếp hàng ' : 'Đã xếp hàng ').$places->count().' địa điểm (hàng đợi "geocoding").');

        return self::SUCCESS;
    }

    /**
     * Địa điểm thiếu / sai tọa độ, chưa xác minh, chưa hết lượt thử và không vừa được kiểm tra trong 24 giờ.
     *
     * @return Builder<Place>
     */
    public static function candidates(): Builder
    {
        $region = config('maps.service_region');

        return Place::query()
            ->where(fn ($q) => $q->whereNull('location_status')->orWhereNotIn('location_status', [Place::LOCATION_VERIFIED, Place::LOCATION_NEEDS_REVIEW]))
            ->where('geocode_attempts', '<', config('maps.geocoding.max_attempts', 3))
            ->where(fn ($q) => $q->whereNull('location_checked_at')->orWhere('location_checked_at', '<', now()->subDay()))
            ->where(fn ($q) => $q->whereNull('lat')->orWhereNull('lng')
                ->orWhereNotBetween('lat', [$region['south'], $region['north']])
                ->orWhereNotBetween('lng', [$region['west'], $region['east']]))
            ->orderBy('created_at');
    }
}
