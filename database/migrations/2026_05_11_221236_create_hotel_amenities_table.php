<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hotel_amenities', function (Blueprint $table) {
            $table->id(); // Hoặc dùng ULID tùy sở thích, nhưng bảng trung gian thường dùng ID tự tăng là đủ

            // Khóa ngoại liên kết tới bảng hotels
            $table->foreignUlid('hotel_id')
                  ->constrained()
                  ->cascadeOnDelete();

            // Khóa ngoại liên kết tới bảng amenities
            $table->foreignUlid('amenity_id')
                  ->constrained()
                  ->cascadeOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_amenities');
    }
};
