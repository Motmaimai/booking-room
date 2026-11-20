<?php

namespace Tests\Feature\Map;

use App\Models\Category;
use App\Models\Place;
use App\Models\PlaceImage;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDomainData;
use Tests\TestCase;

class MapPlacesApiTest extends TestCase
{
    use CreatesDomainData, RefreshDatabase;

    private const VN = '102,7,117,24';

    private function place(array $attributes = []): Place
    {
        return $this->makePlace(User::factory()->create(), ['lat' => 21.0285, 'lng' => 105.8542, ...$attributes]);
    }

    private function features(string $query = 'bbox='.self::VN): array
    {
        return $this->getJson('/api/discovery/map/places?'.$query)->assertOk()->json('features');
    }

    public function test_returns_geojson_with_lng_lat_order_and_minimal_properties(): void
    {
        $place = $this->place(['title' => 'Hồ Gươm', 'description' => 'bí mật dài']);
        PlaceImage::create(['place_id' => $place->id, 'image' => 'places/a.jpg', 'is_primary' => true]);

        $response = $this->getJson('/api/discovery/map/places?bbox='.self::VN.'&zoom=6')->assertOk()
            ->assertJsonPath('type', 'FeatureCollection')
            ->assertJsonPath('meta.count', 1)
            ->assertJsonPath('meta.truncated', false);

        $feature = $response->json('features.0');
        $this->assertSame('Point', $feature['geometry']['type']);
        $this->assertSame([105.8542, 21.0285], $feature['geometry']['coordinates'], 'GeoJSON phải là [lng, lat]');
        $this->assertSame(['id', 'slug', 'title', 'category_id', 'thumb'], array_keys($feature['properties']));
        $this->assertStringEndsWith('places/a.jpg', $feature['properties']['thumb']);
    }

    public function test_excludes_missing_zero_swapped_out_of_region_unpublished_and_flagged_coordinates(): void
    {
        $visible = $this->place(['title' => 'Hợp lệ']);
        $this->place(['lat' => null, 'lng' => null]);
        $this->place(['lat' => 0, 'lng' => 0]);
        $this->place(['lat' => 105.8542, 'lng' => 21.0285]);   // bị đảo
        $this->place(['lat' => 48.85, 'lng' => 2.35]);         // ngoài Việt Nam
        $this->place(['is_published' => false]);
        $this->place()->forceFill(['location_status' => Place::LOCATION_NEEDS_REVIEW])->save();
        $this->place()->forceFill(['location_status' => Place::LOCATION_VERIFIED])->save();

        $ids = collect($this->features())->pluck('properties.id');

        $this->assertCount(2, $ids);
        $this->assertContains($visible->id, $ids);
    }

    public function test_islands_are_inside_the_service_region(): void
    {
        $paracel = $this->place(['lat' => 16.8333, 'lng' => 112.3333]);
        $spratly = $this->place(['lat' => 8.6447, 'lng' => 111.9203]);

        $ids = collect($this->features())->pluck('properties.id');

        $this->assertContains($paracel->id, $ids);
        $this->assertContains($spratly->id, $ids);
    }

    public function test_only_places_inside_bbox_are_returned(): void
    {
        $hanoi = $this->place();
        $this->place(['lat' => 10.7769, 'lng' => 106.7009]); // TP.HCM

        $this->assertSame([$hanoi->id], collect($this->features('bbox=105,20,107,22'))->pluck('properties.id')->all());
    }

    public function test_province_category_and_search_filters(): void
    {
        $province = Province::forceCreate(['slug' => 'ha-noi']);
        $category = Category::forceCreate(['slug' => 'cafe']);
        $match = $this->place(['title' => 'Cà phê Giảng', 'province_id' => $province->id, 'category_id' => $category->id]);
        $this->place(['title' => 'Cà phê khác']);
        $this->place(['title' => 'Phở', 'province_id' => $province->id, 'category_id' => $category->id]);

        $features = $this->features('bbox='.self::VN."&province_id={$province->id}&category_id={$category->id}&q=c%C3%A0%20ph%C3%AA");

        $this->assertSame([$match->id], collect($features)->pluck('properties.id')->all());
    }

    public function test_invalid_requests_are_rejected(): void
    {
        foreach (['', 'bbox=abc', 'bbox=200,7,117,24', 'bbox=110,7,105,24', 'bbox=0,-50,100,50', 'bbox='.self::VN.'&zoom=99', 'bbox='.self::VN.'&province_id=nope'] as $query) {
            $this->getJson('/api/discovery/map/places?'.$query)->assertUnprocessable();
        }
    }

    public function test_limits_number_of_features_and_reports_truncation(): void
    {
        config(['maps.api.max_features' => 2]);
        foreach (range(1, 3) as $i) {
            $this->place(['views' => $i * 10]);
        }

        $response = $this->getJson('/api/discovery/map/places?bbox='.self::VN)->assertOk();

        $this->assertCount(2, $response->json('features'));
        $this->assertTrue($response->json('meta.truncated'));
    }

    public function test_low_zoom_with_many_places_returns_server_side_grid(): void
    {
        config(['maps.api.grid_threshold' => 3]);
        foreach ([[21.02, 105.85], [21.03, 105.86], [21.04, 105.84], [10.77, 106.70]] as [$lat, $lng]) {
            $this->place(['lat' => $lat, 'lng' => $lng]);
        }

        $low = $this->getJson('/api/discovery/map/places?bbox='.self::VN.'&zoom=5')->assertOk()
            ->assertJsonPath('meta.grid', true)
            ->assertJsonPath('meta.total', 4);
        $this->assertEqualsCanonicalizing([3, 1], collect($low->json('features'))->pluck('properties.count')->all());

        $this->getJson('/api/discovery/map/places?bbox='.self::VN.'&zoom=10')->assertOk()
            ->assertJsonPath('meta.grid', false)
            ->assertJsonPath('meta.count', 4);
    }

    public function test_cache_is_refreshed_when_places_change(): void
    {
        $this->assertCount(0, $this->features());

        $this->place();

        $this->assertCount(1, $this->features());
    }

    public function test_popup_summary_is_lazy_and_hides_unpublished(): void
    {
        $province = Province::forceCreate(['slug' => 'ninh-binh']);
        $province->translations()->create(['locale' => 'vi', 'name' => 'Ninh Bình']);
        $place = $this->place(['title' => 'Hang Múa', 'address' => 'Ninh Xuân, Hoa Lư', 'description' => str_repeat('Cảnh đẹp. ', 40), 'province_id' => $province->id]);
        $hidden = $this->place(['is_published' => false]);

        $this->getJson("/api/discovery/map/places/{$place->id}")->assertOk()
            ->assertJsonPath('title', 'Hang Múa')
            ->assertJsonPath('province', 'Ninh Bình')
            ->assertJsonPath('url', route('place.detail', $place->slug))
            ->assertJsonPath('rating', null);
        $this->assertLessThanOrEqual(143, mb_strlen($this->getJson("/api/discovery/map/places/{$place->id}")->json('excerpt')));

        $this->getJson("/api/discovery/map/places/{$hidden->id}")->assertNotFound();
    }

    public function test_province_bounds_come_from_its_places(): void
    {
        $province = Province::forceCreate(['slug' => 'lam-dong']);
        $province->translations()->create(['locale' => 'vi', 'name' => 'Lâm Đồng']);
        $this->place(['province_id' => $province->id, 'lat' => 11.9, 'lng' => 108.4]);
        $this->place(['province_id' => $province->id, 'lat' => 12.1, 'lng' => 108.6]);

        $bounds = $this->getJson("/api/discovery/map/provinces/{$province->id}/bounds")->assertOk()
            ->assertJsonPath('source', 'places')->json('bounds');

        $this->assertEqualsWithDelta([108.35, 11.85, 108.65, 12.15], $bounds, 0.0001);
    }
}
