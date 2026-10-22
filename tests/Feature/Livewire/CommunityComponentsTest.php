<?php

namespace Tests\Feature\Livewire;

use App\Models\FavoriteItinerary;
use App\Models\FavoritePlace;
use App\Models\ItineraryLike;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Concerns\CreatesDomainData;
use Tests\TestCase;

class CommunityComponentsTest extends TestCase
{
    use CreatesDomainData, RefreshDatabase;

    public function test_place_list_renders_feed_and_toggles_favorite(): void
    {
        [$owner, $fan] = User::factory()->count(2)->create();
        $place = $this->makePlace($owner, ['title' => 'Cầu Vàng Bà Nà']);

        Livewire::actingAs($fan)
            ->test('place-list')
            ->assertSee('Cầu Vàng Bà Nà')
            ->call('toggleFavorite', $place->id)
            ->assertDispatched('favoriteUpdated');

        $this->assertTrue(FavoritePlace::where('user_id', $fan->id)->exists());
    }

    public function test_place_list_redirects_guest_to_login_when_liking(): void
    {
        $place = $this->makePlace(User::factory()->create());

        Livewire::test('place-list')->call('toggleLike', $place->id)->assertRedirect(route('login'));
    }

    public function test_place_list_resolves_province_from_coordinates(): void
    {
        $province = Province::forceCreate(['slug' => 'lam-dong']);
        $province->translations()->create(['locale' => 'vi', 'name' => 'Lâm Đồng']);
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response(['address' => ['state' => 'Tỉnh Lâm Đồng']])]);

        Livewire::test('place-list')
            ->call('getCityFromCoordinates', 11.94, 108.45)
            ->assertSet('userCurrentProvince', 'lam-dong');

        $this->assertSame('lam-dong', session('user_province'));
    }

    public function test_itinerary_list_like_and_favorite_page_removal(): void
    {
        [$owner, $fan] = User::factory()->count(2)->create();
        $itinerary = $this->makeItinerary($owner);

        Livewire::actingAs($fan)->test('itinerary-list')
            ->call('toggleLike', $itinerary->id)
            ->call('toggleFavorite', $itinerary->id);

        $this->assertTrue(ItineraryLike::where('user_id', $fan->id)->exists());
        $favorite = FavoriteItinerary::where('user_id', $fan->id)->sole();

        Livewire::actingAs($fan)->test('user.favorite-itinerary')
            ->call('removeFavorite', $favorite->id)
            ->assertDispatched('favoriteUpdated');

        $this->assertSame(0, FavoriteItinerary::count());
    }

    public function test_home_feed_interleaves_a_hotel_after_four_places(): void
    {
        $owner = User::factory()->create();
        foreach (range(1, 5) as $i) {
            $this->makePlace($owner, ['title' => "Điểm $i"]);
        }
        $this->makeHotel($owner, ['name' => 'Khách sạn gợi ý']);

        $items = app(\App\Services\Place\HomeFeedQuery::class)->items(null, 5, 1);

        $this->assertCount(6, $items);
        $this->assertInstanceOf(\App\Models\Hotel::class, $items[4]);
        $this->assertFalse(app(\App\Services\Place\HomeFeedQuery::class)->hasMore(null, 5));
    }
}
