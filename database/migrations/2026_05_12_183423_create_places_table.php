<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('places', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained()->onDelete('cascade'); // Người đăng
            $table->string('title'); // Tên địa điểm ví dụ: Tiệm cà phê tháng 3
            $table->string('slug')->unique();
            $table->text('description')->nullable(); // Bài chia sẻ, cảm nhận
            $table->string('address');
            $table->string('city')->nullable(); // Để lọc theo khu vực

            // Tọa độ để sau này tích hợp Google Maps/Mapbox
            $table->decimal('lat', 10, 8)->nullable();
            $table->decimal('lng', 11, 8)->nullable();

            $table->string('category')->default('coffee'); // coffee, park, beach, camping...
            $table->integer('view_count')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        // Bảng lưu hình ảnh cho địa điểm
        Schema::create('place_images', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('place_id')->constrained()->onDelete('cascade');
            $table->string('image_path');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('place_images');
        Schema::dropIfExists('places');
    }
};
