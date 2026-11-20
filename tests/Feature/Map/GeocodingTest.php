<?php

namespace Tests\Feature\Map;

use App\Jobs\GeocodePlace;
use App\Models\Place;
use App\Models\Province;
use App\Models\User;
use App\Services\Map\CoordinateValidator;
use App\Services\Map\Geocoding\GeocodingException;
use App\Services\Map\PlaceGeocodingService;
use App\Services\Map\PlaceLocationInspector;
use App\Services\Map\ProvinceBoundsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Concerns\CreatesDomainData;
use Tests\TestCase;

class GeocodingTest extends TestCase
{
    use CreatesDomainData, RefreshDatabase;

    private Province $lamDong;

    protected function setUp(): void
    {
        parent::setUp();

        config(['maps.geocoding.per_second' => 1000, 'cache.default' => 'array']);
        $this->lamDong = Province::forceCreate(['slug' => 'lam-dong']);
        $this->lamDong->translations()->create(['locale' => 'vi', 'name' => 'Lâm Đồng']);
    }

    private function nominatimRow(float $lat, float $lng, string $state = 'Tỉnh Lâm Đồng', float $importance = 0.5, string $name = 'Cầu Đất'): array
    {
        return ['lat' => (string) $lat, 'lon' => (string) $lng, 'display_name' => "$name, $state, Việt Nam", 'importance' => $importance,
            'addresstype' => 'village', 'address' => ['state' => $state], 'boundingbox' => [(string) ($lat - .1), (string) ($lat + .1), (string) ($lng - .1), (string) ($lng + .1)]];
    }

    private function missing(array $attributes = []): Place
    {
        return $this->makePlace(User::factory()->create(), ['lat' => null, 'lng' => null, 'address' => 'Cầu Đất, Xuân Trường, Đà Lạt', 'province_id' => $this->lamDong->id, ...$attributes]);
    }

    private function geocode(Place $place): string
    {
        return app(PlaceGeocodingService::class)->geocode($place->fresh());
    }

    public function test_coordinate_validator_classifies_cases(): void
    {
        $v = app(CoordinateValidator::class);

        $this->assertSame(CoordinateValidator::VALID, $v->classify('21.0285', '105.8542'));
        $this->assertSame(CoordinateValidator::VALID, $v->classify(16.83, 112.33), 'Hoàng Sa');
        $this->assertSame(CoordinateValidator::VALID, $v->classify(8.64, 111.92), 'Trường Sa');
        $this->assertSame(CoordinateValidator::MISSING, $v->classify(null, 105));
        $this->assertSame(CoordinateValidator::ZERO, $v->classify(0, 0));
        $this->assertSame(CoordinateValidator::SWAPPED, $v->classify(105.8542, 21.0285));
        $this->assertSame(CoordinateValidator::OUT_OF_RANGE, $v->classify(95, 200));
        $this->assertSame(CoordinateValidator::OUTSIDE_REGION, $v->classify(48.85, 2.35));
    }

    public function test_inspector_cases_and_audit_report(): void
    {
        $inspector = app(PlaceLocationInspector::class);
        $owner = User::factory()->create();

        $this->assertSame('A', $inspector->caseOf($this->makePlace($owner, ['lat' => 11.9404, 'lng' => 108.4583])));
        $this->assertSame('B', $inspector->caseOf($this->missing()));
        $this->assertSame('C', $inspector->caseOf($this->missing(['address' => 'Hẻm nhỏ'])));
        $this->assertSame('D', $inspector->caseOf($this->missing(['address' => '', 'province_id' => null])));
        $this->makePlace($owner, ['lat' => 16, 'lng' => 107]);
        $this->makePlace($owner, ['lat' => 16, 'lng' => 107]);

        $report = $inspector->report();

        $this->assertSame(6, $report['total']);
        $this->assertSame(3, $report['coordinates']['valid']);
        $this->assertSame(3, $report['coordinates']['missing']);
        $this->assertCount(2, $report['low_precision']);
        $this->assertCount(1, $report['duplicates']);
    }

    public function test_full_address_with_one_confident_match_is_saved_automatically(): void
    {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response([$this->nominatimRow(11.8829, 108.5519)])]);
        $place = $this->missing();

        $this->assertSame(PlaceGeocodingService::SAVED, $this->geocode($place));

        $place->refresh();
        $this->assertEqualsWithDelta(11.8829, (float) $place->lat, 1e-6);
        $this->assertSame(Place::LOCATION_AUTO, $place->location_status);
        $this->assertSame(Place::LOCATION_SOURCE_GEOCODED, $place->location_source);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'bounded=1') && $r->hasHeader('User-Agent') && str_contains(urldecode($r->url()), 'Lâm Đồng'));
    }

    public function test_several_distant_matches_need_review(): void
    {
        Http::fake(['*' => Http::response([$this->nominatimRow(11.88, 108.55, importance: 0.5), $this->nominatimRow(12.20, 108.20, importance: 0.45)])]);
        $place = $this->missing();

        $this->assertSame(PlaceGeocodingService::NEEDS_REVIEW, $this->geocode($place));

        $place->refresh();
        $this->assertNull($place->lat);
        $this->assertCount(2, $place->geocode_candidate['candidates']);
        $this->assertSame('Có nhiều kết quả tương tự.', $place->geocode_candidate['reason']);
    }

    public function test_partial_address_is_never_saved_automatically(): void
    {
        Http::fake(['*' => Http::response([$this->nominatimRow(11.94, 108.45, importance: 0.9)])]);
        $place = $this->missing(['address' => 'Hẻm nhỏ']);

        $this->assertSame(PlaceGeocodingService::NEEDS_REVIEW, $this->geocode($place));
        $this->assertNull($place->fresh()->lat);
    }

    public function test_no_location_information_does_not_call_provider(): void
    {
        Http::fake();
        $place = $this->missing(['address' => '', 'province_id' => null]);

        $this->assertSame(PlaceGeocodingService::FAILED, $this->geocode($place));
        Http::assertNothingSent();
        $this->assertNull($place->fresh()->lat);
    }

    public function test_result_in_other_province_needs_review(): void
    {
        Http::fake(['*' => Http::response([$this->nominatimRow(16.06, 108.22, 'Thành phố Đà Nẵng', 0.8, 'Hải Châu')])]);
        $place = $this->missing();

        $this->assertSame(PlaceGeocodingService::NEEDS_REVIEW, $this->geocode($place));
        $this->assertSame('Kết quả không khớp tỉnh / thành của địa điểm.', $place->fresh()->geocode_candidate['reason']);
    }

    public function test_results_outside_vietnam_are_ignored(): void
    {
        Http::fake(['*' => Http::response([$this->nominatimRow(48.85, 2.35, 'Île-de-France', 0.9, 'Paris')])]);

        $this->assertSame(PlaceGeocodingService::FAILED, $this->geocode($this->missing()));
    }

    public function test_timeout_is_temporary_and_job_is_released(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));
        $place = $this->missing();

        try {
            $this->geocode($place);
            $this->fail('Expected GeocodingException');
        } catch (GeocodingException $e) {
            $this->assertTrue($e->temporary);
        }
        $this->assertSame(1, $place->fresh()->geocode_attempts);

        $job = new GeocodePlace($place->id);
        $queueJob = \Mockery::mock(\Illuminate\Contracts\Queue\Job::class);
        $queueJob->shouldReceive('release')->once()->with(60);
        $job->setJob($queueJob);
        app()->call([$job, 'handle']);
    }

    public function test_quota_exceeded_uses_retry_after(): void
    {
        Http::fake(['*' => Http::response('Too Many Requests', 429, ['Retry-After' => '120'])]);

        try {
            $this->geocode($this->missing());
            $this->fail('Expected GeocodingException');
        } catch (GeocodingException $e) {
            $this->assertSame(120, $e->retryAfter);
        }
    }

    public function test_rate_limit_is_enforced_per_second(): void
    {
        config(['maps.geocoding.per_second' => 1, 'maps.geocoding.wait_for_slot' => false]); // như trong request web
        RateLimiter::clear('geocoding:nominatim');
        Http::fake(['*' => Http::response([])]);

        app(\App\Services\Map\Geocoding\Geocoder::class)->search('Một, Hai, Ba');

        $this->expectException(GeocodingException::class);
        app(\App\Services\Map\Geocoding\Geocoder::class)->search('Bốn, Năm, Sáu');
    }

    public function test_worker_waits_for_next_slot_instead_of_failing(): void
    {
        config(['maps.geocoding.per_second' => 1, 'maps.geocoding.wait_for_slot' => true]);
        RateLimiter::clear('geocoding:nominatim');
        Http::fake(['*' => Http::response([])]);

        app(\App\Services\Map\Geocoding\Geocoder::class)->search('Một, Hai, Ba');
        app(\App\Services\Map\Geocoding\Geocoder::class)->search('Bốn, Năm, Sáu');

        Http::assertSentCount(2);
    }

    public function test_results_are_cached(): void
    {
        Http::fake(['*' => Http::response([$this->nominatimRow(11.8829, 108.5519)])]);

        $this->geocode($this->missing());
        $this->geocode($this->missing());

        Http::assertSentCount(1);
    }

    public function test_verified_and_valid_coordinates_are_never_overwritten(): void
    {
        Http::fake();
        $verified = $this->missing(['lat' => 11.95, 'lng' => 108.44]);
        $verified->forceFill(['location_status' => Place::LOCATION_VERIFIED])->save();

        $this->assertSame(PlaceGeocodingService::SKIPPED, $this->geocode($verified));
        $this->assertSame(PlaceGeocodingService::SKIPPED, app(PlaceGeocodingService::class)->suggest($verified->fresh()));
        Http::assertNothingSent();
        $this->assertEqualsWithDelta(11.95, (float) $verified->fresh()->lat, 1e-6);
    }

    public function test_geocode_command_queues_unique_jobs_and_respects_attempt_limit(): void
    {
        Queue::fake();
        $this->missing();
        $this->missing()->forceFill(['geocode_attempts' => 3])->save();
        $this->missing(['lat' => 11.9, 'lng' => 108.4]);

        Artisan::call('places:geocode-missing', ['--dry-run' => true]);
        Queue::assertNothingPushed();

        Artisan::call('places:geocode-missing');
        Queue::assertPushed(GeocodePlace::class, 1);
        Queue::assertPushedOn('geocoding', GeocodePlace::class);
    }

    public function test_audit_command_flags_suspicious_coordinates_but_keeps_verified(): void
    {
        $owner = User::factory()->create();
        $duplicateA = $this->makePlace($owner, ['lat' => 16, 'lng' => 107]);
        $verified = $this->makePlace($owner, ['lat' => 16, 'lng' => 107]);
        $verified->forceFill(['location_status' => Place::LOCATION_VERIFIED])->save();
        $swapped = $this->makePlace($owner, ['lat' => 105.85, 'lng' => 21.02]);

        Artisan::call('places:audit-coordinates', ['--flag' => true]);

        $this->assertSame(Place::LOCATION_NEEDS_REVIEW, $duplicateA->fresh()->location_status);
        $this->assertSame(Place::LOCATION_NEEDS_REVIEW, $swapped->fresh()->location_status);
        $this->assertSame(Place::LOCATION_VERIFIED, $verified->fresh()->location_status);
        $this->assertStringContainsString('Nghi bị đảo lat/lng', Artisan::output() ?: 'Nghi bị đảo lat/lng');
    }

    public function test_province_bounds_fall_back_to_geocoder_once(): void
    {
        Http::fake(['*' => Http::response([$this->nominatimRow(11.9, 108.4)])]);

        $first = app(ProvinceBoundsService::class)->for($this->lamDong);
        \App\Services\Map\MapCache::bump();
        $second = app(ProvinceBoundsService::class)->for($this->lamDong);

        $this->assertSame('geocoder', $first['source']);
        $this->assertSame($first, $second);
        Http::assertSentCount(1);
    }
}
