<?php

namespace Tests\Feature\MobileApi;

use App\Models\Category;
use App\Models\Place;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesDomainData;
use Tests\TestCase;

class MobilePlacesTest extends TestCase
{
    use CreatesDomainData, RefreshDatabase;

    private const HOAN_KIEM = ['lat' => 21.0285, 'lng' => 105.8542];

    private function customer(): User
    {
        return tap($this->userWithRole('user')->fresh(), fn (User $user) => Sanctum::actingAs($user));
    }

    private function province(string $slug, string $name): Province
    {
        $province = Province::firstOrCreate(['slug' => $slug]);
        $province->translations()->updateOrCreate(['locale' => 'vi'], ['name' => $name]);

        return $province;
    }

    public function test_guest_sees_published_places_without_private_data(): void
    {
        $author = User::factory()->create(['phone' => '0911222333']);
        $place = $this->makePlace($author);
        $hidden = $this->makePlace($author, ['is_published' => false]);

        $response = $this->getJson('/api/v1/places')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $place->id)->assertJsonPath('data.0.liked', false);

        $this->assertStringNotContainsString($author->email, $response->getContent());
        $this->assertStringNotContainsString('0911222333', $response->getContent());
        $this->getJson('/api/v1/places/'.$hidden->slug)->assertNotFound();
        $this->getJson('/api/v1/places/'.$hidden->id.'/comments')->assertNotFound();
    }

    public function test_nearby_sorts_by_distance_and_skips_far_or_suspicious_places(): void
    {
        $author = User::factory()->create();
        $far = $this->makePlace($author, ['lat' => 21.06, 'lng' => 105.8542]);
        $near = $this->makePlace($author, ['lat' => 21.0295, 'lng' => 105.8542]);
        $this->makePlace($author, ['lat' => 10.77, 'lng' => 106.69]);
        $this->makePlace($author);
        $this->makePlace($author, [...self::HOAN_KIEM, 'location_status' => Place::LOCATION_NEEDS_REVIEW]);

        $data = $this->getJson('/api/v1/places?scope=nearby&radius_km=10&lat=21.0285&lng=105.8542')->assertOk()->json('data');

        $this->assertSame([$near->id, $far->id], array_column($data, 'id'));
        $this->assertEqualsWithDelta(111, $data[0]['distance_m'], 2);
        $this->getJson('/api/v1/places?scope=nearby')->assertUnprocessable();
    }

    public function test_following_feed_and_follow_toggle(): void
    {
        $me = $this->customer();
        $friend = User::factory()->create();
        $place = $this->makePlace($friend);
        $this->makePlace(User::factory()->create());

        $this->getJson('/api/v1/places?scope=following')->assertJsonCount(0, 'data');
        $this->postJson("/api/v1/travelers/$friend->id/follow")->assertOk()->assertJson(['is_following' => true, 'followers' => 1]);
        $this->getJson('/api/v1/places?scope=following')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $place->id);
        $this->assertDatabaseHas('notifications', ['user_id' => $friend->id, 'title' => 'Người đồng hành mới 👣']);

        $this->postJson("/api/v1/travelers/$friend->id/follow")->assertJson(['is_following' => false, 'followers' => 0]);
        $this->postJson("/api/v1/travelers/$me->id/follow")->assertUnprocessable();
    }

    public function test_stamp_requires_standing_near_the_place(): void
    {
        $me = $this->customer();
        $author = User::factory()->create();
        $place = $this->makePlace($author, [...self::HOAN_KIEM, 'province_id' => $this->province('hanoi', 'Hà Nội')->id]);
        $url = "/api/v1/places/$place->id/visits";

        $this->postJson($url, ['lat' => 21.05, 'lng' => 105.8542])->assertUnprocessable()->assertJsonPath('message', 'Bạn còn cách đây 2,4 km. Đến gần hơn để đóng dấu nhé!');
        $this->postJson($url, [...self::HOAN_KIEM, 'mocked' => true])->assertUnprocessable();
        $this->postJson($url, [...self::HOAN_KIEM, 'accuracy' => 900])->assertUnprocessable();
        $this->assertDatabaseCount('place_visits', 0);

        $this->postJson($url, ['lat' => 21.0290, 'lng' => 105.8542, 'accuracy' => 12, 'note' => 'Sáng sớm rất đẹp'])->assertCreated()
            ->assertJson(['new_province' => true, 'provinces_visited' => 1, 'place' => ['visited' => true, 'visits' => 1]]);
        $this->postJson($url, self::HOAN_KIEM)->assertUnprocessable()->assertJsonPath('message', 'Bạn đã đóng dấu ở đây rồi.');

        $this->getJson($url)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.content', 'Sáng sớm rất đẹp')->assertJsonPath('data.0.user.id', $me->id);
        $this->assertDatabaseHas('notifications', ['user_id' => $author->id, 'title' => 'Có người vừa đến nơi bạn giới thiệu 🛂']);
        $this->getJson("/api/v1/travelers/$author->id")->assertJsonPath('passport.inspired_count', 1);
    }

    public function test_place_without_coordinates_or_own_place_cannot_be_stamped(): void
    {
        $me = $this->customer();
        $noCoordinates = $this->makePlace(User::factory()->create());
        $own = $this->makePlace($me, self::HOAN_KIEM);

        $this->postJson("/api/v1/places/$noCoordinates->id/visits", self::HOAN_KIEM)->assertUnprocessable();
        $this->postJson("/api/v1/places/$own->id/visits", self::HOAN_KIEM)->assertUnprocessable();
    }

    public function test_suggestions_exclude_own_and_visited_places(): void
    {
        $me = $this->customer();
        $author = User::factory()->create();
        $this->makePlace($me, self::HOAN_KIEM);
        $visited = $this->makePlace($author, self::HOAN_KIEM);
        $visited->visits()->create(['user_id' => $me->id, 'distance_m' => 1]);
        $fresh = $this->makePlace($author, self::HOAN_KIEM);

        $this->getJson('/api/v1/places/suggest?radius_km=5&lat=21.0285&lng=105.8542')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $fresh->id);
    }

    public function test_posting_a_place_stores_images_and_reports_the_new_stamp(): void
    {
        Storage::fake('public');
        $me = $this->customer();
        $data = [
            'title' => 'Hồ Gươm sáng sớm', 'address' => 'Hoàn Kiếm', ...self::HOAN_KIEM,
            'province_id' => $this->province('hanoi', 'Hà Nội')->id, 'category_id' => Category::create(['slug' => 'checkin', 'icon' => '📸'])->id,
        ];

        $this->postJson('/api/v1/places', $data)->assertJsonValidationErrors('images');
        $photo = ['images' => [UploadedFile::fake()->image('a.jpg', 900, 600)]];
        $this->post('/api/v1/places', [...$data, 'lat' => 48.85, 'lng' => 2.35, ...$photo], ['Accept' => 'application/json'])->assertJsonValidationErrors('lat');

        $this->post('/api/v1/places', [...$data, ...$photo], ['Accept' => 'application/json'])
            ->assertCreated()->assertJson(['new_province' => true, 'place' => ['title' => 'Hồ Gươm sáng sớm', 'author' => ['id' => $me->id]]])
            ->assertJsonCount(1, 'place.images');
    }

    public function test_only_the_author_can_delete_a_place(): void
    {
        $this->customer();
        $place = $this->makePlace(User::factory()->create());

        $this->deleteJson("/api/v1/places/$place->id")->assertForbidden();
        $this->assertModelExists($place);
    }

    public function test_like_save_and_comment(): void
    {
        $this->customer();
        $place = $this->makePlace(User::factory()->create());

        $this->postJson("/api/v1/places/$place->slug/like")->assertJson(['liked' => true, 'likes' => 1]);
        $this->postJson("/api/v1/places/$place->slug/save")->assertJson(['saved' => true]);
        $this->postJson("/api/v1/places/$place->slug/comments", ['content' => 'Đẹp quá'])->assertCreated();
        $this->getJson('/api/v1/me/saved')->assertJsonCount(1, 'data')->assertJson(['data' => [['liked' => true, 'saved' => true, 'comments' => 1]]]);
    }

    public function test_passport_counts_provinces_streak_and_collections(): void
    {
        config(['passport.collections' => ['x' => ['name' => 'X', 'icon' => 'x', 'tagline' => '', 'provinces' => ['hanoi', 'hue']]]]);
        $this->travelTo('2026-12-23 10:00');
        $user = User::factory()->create();
        $hanoi = $this->province('hanoi', 'Hà Nội');
        $hue = $this->province('hue', 'Huế');
        $this->makePlace($user, ['province_id' => $hanoi->id, 'created_at' => '2026-12-09 08:00']);
        $this->makePlace($user, ['province_id' => $hanoi->id, 'created_at' => '2026-12-16 08:00']);
        $this->makePlace($user, ['province_id' => $hue->id, 'created_at' => '2026-10-01 08:00']);
        $this->makePlace($user, ['province_id' => $hue->id, 'created_at' => '2026-12-22 08:00', 'is_published' => false]);

        $passport = $this->getJson("/api/v1/travelers/$user->id")->assertOk()->json('passport');

        $this->assertSame(2, $passport['provinces_visited']);
        $this->assertSame(['hue', 'hanoi'], array_column($passport['stamps'], 'slug'));
        $this->assertSame(['weeks' => 2, 'active_this_week' => false], $passport['streak']);
        $this->assertSame([2, 2], [$passport['collections'][0]['done'], $passport['collections'][0]['total']]);
    }

    public function test_leaderboard_names_a_local_guide_once_there_are_enough_points(): void
    {
        $hanoi = $this->province('hanoi', 'Hà Nội');
        $expert = User::factory()->create();
        $newbie = User::factory()->create();
        $this->makePlace($newbie, ['province_id' => $hanoi->id]);
        $this->getJson("/api/v1/leaderboard?province_id=$hanoi->id")->assertOk()->assertJsonPath('local_guide', null);

        $this->makePlace($expert, ['province_id' => $hanoi->id]);
        $this->makePlace($expert, ['province_id' => $hanoi->id]);

        $this->getJson("/api/v1/leaderboard?province_id=$hanoi->id")->assertJsonPath('local_guide.id', $expert->id)
            ->assertJsonPath('items.0.points', 6)->assertJsonPath('items.1.user.id', $newbie->id);
    }

    public function test_notifications_belong_to_the_viewer(): void
    {
        $me = $this->customer();
        $mine = \App\Models\Notification::create(['user_id' => $me->id, 'title' => 'A', 'content' => '<b>x</b>', 'type' => 'info']);
        $other = \App\Models\Notification::create(['user_id' => User::factory()->create()->id, 'title' => 'B', 'content' => 'y', 'type' => 'info']);

        $this->getJson('/api/v1/me/notifications')->assertJsonCount(1, 'data')->assertJsonPath('data.0.content', 'x');
        $this->postJson("/api/v1/me/notifications/$mine->id/read")->assertNoContent();
        $this->postJson("/api/v1/me/notifications/$other->id/read")->assertNotFound();
    }

    public function test_itinerary_detail_and_catalog(): void
    {
        $this->customer();
        $itinerary = $this->makeItinerary(User::factory()->create());
        $itinerary->days()->create(['day_number' => 1, 'title' => 'Ngày 1', 'activities' => [['time' => '08:00', 'activity_type' => 'food', 'content' => 'Phở', 'thumbnail' => ['itineraries/a.jpg']]]]);

        $this->getJson("/api/v1/itineraries/$itinerary->slug")->assertOk()
            ->assertJsonPath('data.days.0.activities.0.type', 'Ăn uống')->assertJsonCount(1, 'data.days.0.activities.0.images');
        $this->postJson("/api/v1/itineraries/$itinerary->slug/like")->assertJson(['liked' => true, 'likes' => 1]);
        $this->getJson('/api/v1/catalog')->assertOk()->assertJsonCount(2, 'map.archipelago_labels.features');
    }
}
