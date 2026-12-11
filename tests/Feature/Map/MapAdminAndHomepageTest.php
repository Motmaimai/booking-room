<?php

namespace Tests\Feature\Map;

use App\Filament\Resources\Places\Pages\ListPlaces;
use App\Filament\Resources\Places\Pages\ViewPlace;
use App\Jobs\GeocodePlace;
use App\Models\Place;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\Concerns\CreatesDomainData;
use Tests\TestCase;

class MapAdminAndHomepageTest extends TestCase
{
    use CreatesDomainData, RefreshDatabase;

    private function place(array $attributes = []): Place
    {
        return $this->makePlace(User::factory()->create(), ['lat' => 21.0285, 'lng' => 105.8542, ...$attributes]);
    }

    // ------------------------------------------------------------------ Trang chủ

    public function test_dedicated_map_renders_searchable_province_filter(): void
    {
        $this->get(route('place.map'))
            ->assertOk()
            ->assertSee('discoveryMap(', false)
            ->assertSee('role="combobox"', false)
            ->assertSee('role="listbox"', false)
            ->assertSee(route('place.index'), false)
            ->assertSee(route('home'), false)
            ->assertDontSee('global-page-loader', false)
            ->assertDontSee('footer-title', false);
    }

    public function test_homepage_renders_map_instead_of_place_list_and_reports_missing_locations(): void
    {
        $this->place();
        $this->place(['lat' => null, 'lng' => null]);

        $this->get('/')
            ->assertOk()
            ->assertSee('discoveryMap(', false)
            ->assertSee('discovery-map-title', false)
            ->assertSee('1 địa điểm chưa có vị trí trên bản đồ', false)
            ->assertDontSeeLivewire('new-places');
    }

    public function test_initial_province_comes_from_location_context(): void
    {
        $province = Province::firstOrCreate(['slug' => 'ha-noi']);

        $html = $this->withSession(['user_province' => 'ha-noi'])->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/initialProvinceId\\\\u0022:\\\\u0022'.preg_quote($province->id, '/').'|"initialProvinceId":"'.preg_quote($province->id, '/').'"/', $html);
    }

    // ------------------------------------------------------------------ Tra cứu địa chỉ cho admin

    public function test_admin_geocode_endpoint_is_forbidden_for_regular_users(): void
    {
        Http::fake();

        $this->actingAs($this->userWithRole('user'))
            ->getJson('/admin-tools/map/geocode?q=Hồ Gươm, Hà Nội')
            ->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_admin_geocode_endpoint_returns_candidates_inside_service_region(): void
    {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response([
            ['lat' => '21.0287', 'lon' => '105.8524', 'display_name' => 'Hồ Gươm, Hà Nội, Việt Nam', 'importance' => 0.6, 'addresstype' => 'water', 'address' => ['city' => 'Hà Nội']],
        ])]);

        $this->actingAs($this->userWithRole('super_admin'))
            ->getJson('/admin-tools/map/geocode?q='.urlencode('Hồ Gươm, Hà Nội'))
            ->assertOk()
            ->assertJsonPath('results.0.display_name', 'Hồ Gươm, Hà Nội, Việt Nam')
            ->assertJsonPath('results.0.lat', 21.0287);

        $this->actingAs($this->userWithRole('super_admin'))->getJson('/admin-tools/map/geocode?q=a')->assertUnprocessable();
    }

    // ------------------------------------------------------------------ Filament

    public function test_admin_sets_verified_location_from_picker(): void
    {
        $place = $this->place(['lat' => null, 'lng' => null]);

        Livewire::actingAs($this->userWithRole('super_admin'))
            ->test(ListPlaces::class)
            ->callTableAction('editLocation', $place, ['lat' => 16.0544, 'lng' => 108.2022, 'verified' => true])
            ->assertHasNoTableActionErrors();

        $place->refresh();
        $this->assertEqualsWithDelta(16.0544, (float) $place->lat, 1e-6);
        $this->assertEqualsWithDelta(108.2022, (float) $place->lng, 1e-6);
        $this->assertSame(Place::LOCATION_SOURCE_ADMIN, $place->location_source);
        $this->assertSame(Place::LOCATION_VERIFIED, $place->location_status);
    }

    public function test_admin_cannot_save_coordinates_outside_service_region(): void
    {
        $place = $this->place(['lat' => null, 'lng' => null]);

        Livewire::actingAs($this->userWithRole('super_admin'))
            ->test(ListPlaces::class)
            ->callTableAction('editLocation', $place, ['lat' => 48.8566, 'lng' => 2.3522, 'verified' => true]);

        $this->assertNull($place->fresh()->lat);

        Livewire::actingAs($this->userWithRole('super_admin'))
            ->test(ListPlaces::class)
            ->callTableAction('editLocation', $place, ['lat' => 120, 'lng' => 105, 'verified' => true])
            ->assertHasTableActionErrors(['lat']);
    }

    public function test_admin_accepts_geocoding_suggestion(): void
    {
        $place = $this->place(['lat' => null, 'lng' => null]);
        $place->forceFill([
            'location_status' => Place::LOCATION_NEEDS_REVIEW,
            'geocode_candidate' => ['reason' => 'Cần xác nhận', 'candidates' => [
                ['lat' => 11.8829, 'lng' => 108.5519, 'display_name' => 'Cầu Đất, Lâm Đồng', 'confidence' => 0.5, 'provider' => 'nominatim'],
                ['lat' => 11.95, 'lng' => 108.45, 'display_name' => 'Đà Lạt, Lâm Đồng', 'confidence' => 0.4, 'provider' => 'nominatim'],
            ]],
        ])->save();

        Livewire::actingAs($this->userWithRole('super_admin'))
            ->test(ViewPlace::class, ['record' => $place->getRouteKey()])
            ->callAction('acceptSuggestion', ['index' => 1])
            ->assertHasNoActionErrors();

        $place->refresh();
        $this->assertEqualsWithDelta(11.95, (float) $place->lat, 1e-6);
        $this->assertSame(Place::LOCATION_VERIFIED, $place->location_status);
        $this->assertSame(Place::LOCATION_SOURCE_GEOCODED, $place->location_source);
    }

    public function test_bulk_action_only_queues_places_that_need_geocoding(): void
    {
        Queue::fake();

        $missing = $this->place(['lat' => null, 'lng' => null, 'address' => '12 Tràng Tiền, Hoàn Kiếm']);
        $failed = $this->place(['lat' => null, 'lng' => null, 'address' => '1 Nguyễn Huệ, Quận 1']);
        $failed->forceFill(['location_status' => Place::LOCATION_FAILED, 'geocode_attempts' => 3])->save();
        $valid = $this->place();
        $verified = $this->place(['lat' => null, 'lng' => null]);
        $verified->forceFill(['location_status' => Place::LOCATION_VERIFIED])->save();

        Livewire::actingAs($this->userWithRole('super_admin'))
            ->test(ListPlaces::class)
            ->callTableBulkAction('queueGeocoding', [$missing, $failed, $valid, $verified]);

        Queue::assertPushed(GeocodePlace::class, 2);
        Queue::assertPushed(GeocodePlace::class, fn (GeocodePlace $job) => in_array($job->placeId, [$missing->id, $failed->id], true));
        $this->assertSame(0, $failed->fresh()->geocode_attempts, 'Lượt thử của địa điểm thất bại được đặt lại');
        Http::assertNothingSent();
    }

    public function test_location_filter_separates_has_missing_and_pending(): void
    {
        $valid = $this->place();
        $missing = $this->place(['lat' => null, 'lng' => null]);
        $review = $this->place();
        $review->forceFill(['location_status' => Place::LOCATION_NEEDS_REVIEW])->save();
        $invalid = $this->place(['lat' => 0, 'lng' => 0]);

        $admin = $this->userWithRole('super_admin');

        Livewire::actingAs($admin)->test(ListPlaces::class)
            ->filterTable('location', 'has')
            ->assertCanSeeTableRecords([$valid, $review])
            ->assertCanNotSeeTableRecords([$missing, $invalid]);

        Livewire::actingAs($admin)->test(ListPlaces::class)
            ->filterTable('location', 'missing')
            ->assertCanSeeTableRecords([$missing])
            ->assertCanNotSeeTableRecords([$valid, $invalid]);

        Livewire::actingAs($admin)->test(ListPlaces::class)
            ->filterTable('location', 'invalid')
            ->assertCanSeeTableRecords([$invalid])
            ->assertCanNotSeeTableRecords([$valid, $missing]);

        Livewire::actingAs($admin)->test(ListPlaces::class)
            ->filterTable('location', 'needs_review')
            ->assertCanSeeTableRecords([$review])
            ->assertCanNotSeeTableRecords([$valid, $missing]);
    }
}
