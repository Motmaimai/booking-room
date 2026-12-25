<?php

namespace App\Services\Community;

use App\Exceptions\BusinessException;
use App\Models\Place;
use App\Models\PlaceVisit;
use App\Models\User;
use App\Services\Map\CoordinateValidator;
use App\Services\Map\GeoDistance;
use Illuminate\Support\Str;

/**
 * Đóng dấu "Tôi đã đến đây": chỉ khi GPS của người dùng ở gần địa điểm.
 *
 * Tọa độ do điện thoại gửi lên nên vẫn có thể bị giả lập; app gửi kèm cờ `mocked` (Android) và
 * server từ chối khi cờ bật, nhưng đây không phải là bằng chứng tuyệt đối.
 */
class PlaceVisitService
{
    public function __construct(
        private readonly CoordinateValidator $coordinates,
        private readonly ActivityNotifier $notifier,
    ) {}

    /**
     * @param  array{lat: float, lng: float, accuracy?: ?float, mocked?: bool, note?: ?string}  $position
     *
     * @throws BusinessException
     */
    public function stamp(User $user, Place $place, array $position): PlaceVisit
    {
        if ($place->user_id === $user->id) {
            throw new BusinessException('Đây là địa điểm bạn đăng, con dấu đã có sẵn trong hộ chiếu của bạn.');
        }

        if (! $this->canBeStamped($place)) {
            throw new BusinessException('Địa điểm này chưa có tọa độ chính xác nên chưa thể đóng dấu.');
        }

        if ($position['mocked'] ?? false) {
            throw new BusinessException('Điện thoại đang dùng vị trí giả lập. Hãy tắt đi rồi thử lại nhé.');
        }

        if (($position['accuracy'] ?? 0) > config('passport.max_accuracy_m')) {
            throw new BusinessException('Tín hiệu GPS đang yếu. Hãy ra chỗ thoáng hơn rồi thử lại.');
        }

        $distance = (int) round(GeoDistance::meters($position['lat'], $position['lng'], (float) $place->lat, (float) $place->lng));

        if ($distance > config('passport.visit_radius_m')) {
            throw new BusinessException('Bạn còn cách đây '.$this->humanDistance($distance).'. Đến gần hơn để đóng dấu nhé!');
        }

        $visit = PlaceVisit::firstOrCreate(
            ['user_id' => $user->id, 'place_id' => $place->id],
            ['note' => trim((string) ($position['note'] ?? '')) ?: null, 'distance_m' => $distance],
        );

        if (! $visit->wasRecentlyCreated) {
            throw new BusinessException('Bạn đã đóng dấu ở đây rồi.');
        }

        $this->notifier->notify(
            $place->user_id,
            $user,
            'Có người vừa đến nơi bạn giới thiệu 🛂',
            $user->name.' vừa đóng dấu tại "'.Str::limit($place->title, 30).'"',
            'fa-solid fa-stamp text-rose-500',
            route('place.detail', ['slug' => $place->slug]),
        );

        return $visit;
    }

    /** Cùng điều kiện với việc hiện địa điểm trên bản đồ: tọa độ hợp lệ và không bị đánh dấu nghi ngờ. */
    public function canBeStamped(Place $place): bool
    {
        return $this->coordinates->isValid($place->lat, $place->lng)
            && in_array($place->location_status, [null, Place::LOCATION_VERIFIED, Place::LOCATION_AUTO], true);
    }

    private function humanDistance(int $meters): string
    {
        return $meters < 1000 ? $meters.' m' : number_format($meters / 1000, 1, ',', '.').' km';
    }
}
