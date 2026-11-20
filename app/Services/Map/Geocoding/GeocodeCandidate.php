<?php

namespace App\Services\Map\Geocoding;

final class GeocodeCandidate
{
    /**
     * @param  array{0: float, 1: float, 2: float, 3: float}|null  $bounds  [west, south, east, north]
     */
    public function __construct(
        public readonly float $lat,
        public readonly float $lng,
        public readonly string $displayName,
        public readonly float $confidence,
        public readonly ?string $region = null,   // tỉnh / thành theo dữ liệu của nhà cung cấp
        public readonly ?string $type = null,
        public readonly ?array $bounds = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(string $provider): array
    {
        return [
            'lat' => $this->lat,
            'lng' => $this->lng,
            'display_name' => $this->displayName,
            'confidence' => round($this->confidence, 3),
            'region' => $this->region,
            'type' => $this->type,
            'provider' => $provider,
        ];
    }
}
