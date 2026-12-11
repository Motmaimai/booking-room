<?php

namespace App\Services\Review;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Review;
use App\Models\ReviewImage;
use App\Models\User;
use App\Services\Media\ImageUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Khách gửi đánh giá khách sạn (điểm tổng, điểm thành phần, ảnh).
 */
class ReviewService
{
    public function __construct(private ImageUploadService $uploads) {}

    /**
     * @param  array{rating: int, comment: string, cleanliness: int, service: int, location: int, value: int}  $data
     * @param  array<int, UploadedFile>  $photos
     */
    public function submit(User $author, Hotel $hotel, array $data, array $photos = [], ?string $bookingId = null): Review
    {
        $uploads = [];
        foreach ($photos as $index => $photo) {
            $uploads[] = [$photo, 'review', "photos.$index"];
        }

        return $this->uploads->persist($uploads, fn (array $paths) => DB::transaction(function () use ($author, $hotel, $data, $paths, $bookingId) {
            $review = Review::create([
                'hotel_id' => $hotel->id,
                'user_id' => $author->id,
                'booking_id' => $this->ownBookingId($author, $hotel, $bookingId),
                'rating' => $data['rating'],
                'comment' => $data['comment'],
                'cleanliness' => $data['cleanliness'],
                'service' => $data['service'],
                'location' => $data['location'],
                'value' => $data['value'],
                'is_visible' => true,
            ]);

            foreach ($paths as $path) {
                ReviewImage::create([
                    'review_id' => $review->id,
                    'image' => $path,
                ]);
            }

            return $review;
        }));
    }

    /**
     * Chỉ gắn đánh giá với đơn đặt phòng của chính người viết tại khách sạn này.
     */
    private function ownBookingId(User $author, Hotel $hotel, ?string $bookingId): ?string
    {
        if (! $bookingId) {
            return null;
        }

        return Booking::whereKey($bookingId)
            ->where('user_id', $author->id)
            ->where('hotel_id', $hotel->id)
            ->value('id');
    }
}
