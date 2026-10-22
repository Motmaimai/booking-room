<?php

namespace Tests\Feature;

use App\Models\Hotel;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\CreatesDomainData;
use Tests\TestCase;

class UserAccountTest extends TestCase
{
    use CreatesDomainData, RefreshDatabase;

    public function test_hotel_owner_registration_creates_inactive_hotel(): void
    {
        Role::findOrCreate('hotel_owner', 'web');

        $response = $this->post('/register', [
            'name' => 'Chủ Homestay',
            'email' => 'owner@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'hotel_owner',
            'hotel_name' => 'Mây Homestay',
            'hotel_phone' => '0900000000',
            'city' => 'Đà Lạt',
            'address' => '12 Hoa Hồng',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $user = User::where('email', 'owner@example.com')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasRole('hotel_owner'));
        $hotel = Hotel::where('owner_id', $user->id)->sole();
        $this->assertFalse((bool) $hotel->is_active);
        $this->assertStringStartsWith('may-homestay-', $hotel->slug);
    }

    public function test_hotel_owner_registration_requires_hotel_fields(): void
    {
        $this->post('/register', [
            'name' => 'A', 'email' => 'a@example.com', 'password' => 'password',
            'password_confirmation' => 'password', 'role' => 'hotel_owner',
        ])->assertSessionHasErrors(['hotel_name' => 'Vui lòng nhập tên khách sạn.']);
    }

    public function test_profile_update_replaces_avatar_and_stores_cover(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['avatar' => 'avatars/old.jpg']);
        Storage::disk('public')->put('avatars/old.jpg', 'x');

        $this->actingAs($user)->patch('/profile', [
            'name' => 'Tên mới',
            'email' => $user->email,
            'avatar' => UploadedFile::fake()->image('a.jpg'),
            'cover_photo' => UploadedFile::fake()->image('c.jpg'),
        ])->assertRedirect('/profile');

        $user->refresh();
        $this->assertSame('Tên mới', $user->name);
        Storage::disk('public')->assertMissing('avatars/old.jpg');
        Storage::disk('public')->assertExists($user->avatar);
        Storage::disk('public')->assertExists($user->cover_photo);
    }

    public function test_cover_photo_must_be_an_image(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name, 'email' => $user->email,
            'cover_photo' => UploadedFile::fake()->create('script.php', 1, 'text/x-php'),
        ])->assertSessionHasErrors('cover_photo');
    }

    public function test_language_switch_persists_locale_for_signed_in_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/lang/en')->assertRedirect();

        $this->assertSame('en', session('locale'));
        $this->assertSame('en', $user->fresh()->locale);
        $this->get('/lang/fr');
        $this->assertSame('en', session('locale'));
    }

    public function test_onesignal_id_is_saved(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/update-onesignal-id', ['onesignal_id' => 'abc-123'])
            ->assertOk()->assertJson(['success' => true]);
        $this->assertSame('abc-123', $user->fresh()->onesignal_id);

        $this->actingAs($user)->postJson('/update-onesignal-id', [])->assertUnprocessable();
    }

    public function test_dashboard_avatar_upload_goes_through_profile_service(): void
    {
        Storage::fake('public');
        $user = $this->userWithRole('user', ['avatar' => 'avatars/old.png']);
        Storage::disk('public')->put('avatars/old.png', 'x');

        Livewire::actingAs($user)
            ->test('user.dashboard')
            ->set('avatar', UploadedFile::fake()->image('me.png'))
            ->assertHasNoErrors();

        Storage::disk('public')->assertExists($user->fresh()->avatar);
        Storage::disk('public')->assertMissing('avatars/old.png');
    }

    public function test_review_ignores_booking_of_another_user(): void
    {
        Storage::fake('public');
        [$owner, $guest, $other] = [User::factory()->create(), User::factory()->create(), User::factory()->create()];
        $hotel = $this->makeHotel($owner);
        $foreignBooking = $this->makeBooking($this->makeRoomType($hotel), $other);

        Livewire::actingAs($guest)
            ->test('hotel-reviews', ['hotel' => $hotel])
            ->set('comment', 'Phòng sạch, view đẹp, chủ nhà thân thiện.')
            ->set('booking_id', $foreignBooking->id)
            ->call('submitReview')
            ->assertDispatched('review-added');

        $review = $hotel->reviews()->sole();
        $this->assertSame($guest->id, $review->user_id);
        $this->assertNull($review->booking_id);
    }

    public function test_booking_success_page_is_private_to_the_customer(): void
    {
        $owner = User::factory()->create();
        $customer = $this->userWithRole('user');
        $stranger = $this->userWithRole('user');
        $booking = $this->makeBooking($this->makeRoomType($this->makeHotel($owner)), $customer);

        $this->actingAs($stranger)->get(route('hotel.booking.success', $booking->id))->assertForbidden();
        $this->actingAs($customer)->get(route('hotel.booking.success', $booking->id))->assertOk();
    }
}
