<?php

namespace Tests\Feature\Livewire;

use App\Models\PlaceImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\CreatesDomainData;
use Tests\TestCase;

class OwnershipGuardsTest extends TestCase
{
    use CreatesDomainData, RefreshDatabase;

    public function test_place_edit_modal_rejects_non_owner(): void
    {
        [$owner, $stranger] = User::factory()->count(2)->create();
        $place = $this->makePlace($owner);

        Livewire::actingAs($stranger)
            ->test('common.place-edit-modal')
            ->call('openModal', $place->id)
            ->assertForbidden();
    }

    public function test_place_edit_modal_cannot_delete_image_of_other_place_by_tampering_place_id(): void
    {
        [$owner, $stranger] = User::factory()->count(2)->create();
        $victim = $this->makePlace($owner);
        $image = PlaceImage::create(['place_id' => $victim->id, 'image' => 'x.jpg', 'is_primary' => true]);

        Livewire::actingAs($stranger)
            ->test('common.place-edit-modal')
            ->set('placeId', $victim->id)
            ->call('deleteImage', $image->id)
            ->assertForbidden();

        $this->assertModelExists($image);
    }

    public function test_owner_can_edit_place_through_modal(): void
    {
        $owner = User::factory()->create();
        $province = \App\Models\Province::forceCreate(['slug' => 'da-nang']);
        $category = \App\Models\Category::forceCreate(['slug' => 'bien']);
        $category->translations()->create(['locale' => 'vi', 'name' => 'Biển']);
        $place = $this->makePlace($owner, ['province_id' => $province->id, 'category_id' => $category->id]);

        Livewire::actingAs($owner)
            ->test('common.place-edit-modal')
            ->call('openModal', $place->id)
            ->set('title', 'Tên mới của địa điểm')
            ->call('updatePlace')
            ->assertDispatched('placeUpdated');

        $this->assertSame('Tên mới của địa điểm', $place->fresh()->title);
    }

    public function test_itinerary_edit_modal_rejects_non_owner(): void
    {
        [$owner, $stranger] = User::factory()->count(2)->create();
        $itinerary = $this->makeItinerary($owner);

        Livewire::actingAs($stranger)
            ->test('common.itinerary-edit-modal')
            ->call('openModal', $itinerary->id)
            ->assertForbidden();
    }

    public function test_checkin_create_and_edit_enforce_the_same_album_limit(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $province = \App\Models\Province::forceCreate(['slug' => 'da-nang']);
        $category = \App\Models\Category::forceCreate(['slug' => 'bien']);
        $category->translations()->create(['locale' => 'vi', 'name' => 'Biển']);
        $photos = [];
        for ($index = 0; $index < 5; $index++) {
            $photos[] = UploadedFile::fake()->image("photo-$index.jpg");
        }

        Livewire::actingAs($owner)->test('user.place-create')
            ->set('title', 'Địa điểm mới')
            ->set('address', 'Đà Nẵng')
            ->set('province_id', $province->id)
            ->set('category_id', $category->id)
            ->set('images', $photos)
            ->call('save')
            ->assertRedirect('/places');

        $place = \App\Models\Place::where('user_id', $owner->id)->sole();
        Livewire::actingAs($owner)->test('common.place-edit-modal')
            ->call('openModal', $place->id)
            ->set('newImages', [UploadedFile::fake()->image('extra.jpg')])
            ->call('updatePlace')
            ->assertHasErrors('newImages');

        $this->assertSame(5, $place->images()->count());
        $this->assertCount(5, Storage::disk('public')->allFiles('places'));
    }
}
