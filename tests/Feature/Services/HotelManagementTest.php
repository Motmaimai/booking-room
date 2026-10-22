<?php

namespace Tests\Feature\Services;

use App\Exceptions\BusinessException;
use App\Models\Amenity;
use App\Models\HotelImage;
use App\Models\RoomTypeImage;
use App\Models\User;
use App\Services\Hotel\HotelAmenityService;
use App\Services\Hotel\HotelImageService;
use App\Services\Hotel\HotelProfileService;
use App\Services\Hotel\RoomTypeService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\CreatesDomainData;
use Tests\TestCase;

class HotelManagementTest extends TestCase
{
    use CreatesDomainData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_renaming_hotel_regenerates_slug_and_ignores_owner_change(): void
    {
        [$owner, $attacker] = User::factory()->count(2)->create();
        $hotel = $this->makeHotel($owner, ['name' => 'Cũ', 'slug' => 'cu']);

        app(HotelProfileService::class)->update($hotel, ['name' => 'Mây Lodge', 'owner_id' => $attacker->id]);

        $hotel->refresh();
        $this->assertStringStartsWith('may-lodge-', $hotel->slug);
        $this->assertSame($owner->id, $hotel->owner_id);
    }

    public function test_first_uploaded_image_becomes_primary_and_primary_moves_on_delete(): void
    {
        $hotel = $this->makeHotel(User::factory()->create());
        $service = app(HotelImageService::class);

        $service->upload($hotel, [UploadedFile::fake()->image('1.jpg'), UploadedFile::fake()->image('2.jpg')]);
        [$first, $second] = $hotel->images()->orderBy('sort_order')->get()->all();
        $this->assertTrue((bool) $first->is_primary);

        $service->delete($hotel, $first->id);

        $this->assertTrue((bool) $second->fresh()->is_primary);
        Storage::disk('public')->assertMissing($first->image);
    }

    public function test_image_operations_ignore_images_of_other_hotels(): void
    {
        $owner = User::factory()->create();
        $mine = $this->makeHotel($owner);
        $theirs = $this->makeHotel(User::factory()->create());
        $foreign = HotelImage::create(['hotel_id' => $theirs->id, 'image' => 'x.jpg', 'is_primary' => true]);

        app(HotelImageService::class)->delete($mine, $foreign->id);
        $this->assertModelExists($foreign);

        $this->expectException(ModelNotFoundException::class);
        app(HotelImageService::class)->setPrimary($mine, $foreign->id);
    }

    public function test_amenity_name_must_be_unique_per_hotel_and_delete_is_scoped(): void
    {
        $hotel = $this->makeHotel(User::factory()->create());
        $other = $this->makeHotel(User::factory()->create());
        $service = app(HotelAmenityService::class);

        $service->create($hotel, 'Wifi', 'fa-solid fa-wifi');
        $foreign = $service->create($other, 'Hồ bơi', 'fa-solid fa-water');

        $this->assertFalse($service->delete($hotel, $foreign->id));
        $this->assertModelExists($foreign);

        $this->expectException(BusinessException::class);
        $service->create($hotel, 'Wifi', 'fa-solid fa-wifi');
    }

    public function test_room_type_save_cannot_touch_other_hotels_rooms(): void
    {
        $hotel = $this->makeHotel(User::factory()->create());
        $foreignRoom = $this->makeRoomType($this->makeHotel(User::factory()->create()), ['name' => 'Không được sửa']);

        try {
            app(RoomTypeService::class)->saveAll($hotel, [['id' => $foreignRoom->id, 'name' => 'Bị sửa', 'base_price' => 1]]);
            $this->fail('Expected ModelNotFoundException');
        } catch (ModelNotFoundException) {
        }

        $this->assertSame('Không được sửa', $foreignRoom->fresh()->name);
    }

    public function test_room_type_save_creates_rooms_with_prices_and_amenities(): void
    {
        $hotel = $this->makeHotel(User::factory()->create());
        $wifi = Amenity::create(['name' => 'Wifi', 'icon' => 'fa-wifi']);

        app(RoomTypeService::class)->saveAll($hotel, [[
            'name' => 'Bungalow',
            'base_price' => 900000,
            'quantity' => 3,
            'hotel_id' => 'tampered',
            'amenities' => [['id' => $wifi->id]],
            'prices' => [0 => 1200000, 6 => 1100000, 9 => 1],
        ]], [[UploadedFile::fake()->image('r.jpg')]]);

        $room = $hotel->roomTypes()->sole();
        $this->assertSame([$wifi->id], $room->amenities()->pluck('amenities.id')->all());
        $this->assertEqualsCanonicalizing([0, 6], $room->prices()->pluck('day_of_week')->all());
        $this->assertSame(1, RoomTypeImage::where('room_type_id', $room->id)->count());
    }

    public function test_room_type_manager_cannot_delete_foreign_room_image(): void
    {
        $owner = User::factory()->create();
        $hotel = $this->makeHotel($owner);
        $this->makeRoomType($hotel);
        $foreignRoom = $this->makeRoomType($this->makeHotel(User::factory()->create()));
        $foreignImage = RoomTypeImage::create(['room_type_id' => $foreignRoom->id, 'image' => 'r.jpg']);

        Livewire::actingAs($owner)
            ->test('hotel.room-type-manager', ['hotel' => $hotel])
            ->call('removeImage', 0, 0, $foreignImage->id);

        $this->assertModelExists($foreignImage);
    }
}
