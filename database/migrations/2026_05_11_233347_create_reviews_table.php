<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('hotel_id')->constrained()->onDelete('cascade');
            $table->foreignUlid('user_id')->constrained()->onDelete('cascade');
            $table->foreignUlid('booking_id')->nullable()->constrained()->onDelete('set null');

            // Điểm đánh giá tổng quát
            $table->tinyInteger('rating')->default(5);

            // Nội dung bình luận
            $table->text('comment');

            // Điểm đánh giá chi tiết (theo giao diện bạn yêu cầu)
            $table->tinyInteger('cleanliness')->default(5);
            $table->tinyInteger('service')->default(5);
            $table->tinyInteger('location')->default(5);
            $table->tinyInteger('value')->default(5);

            // Trạng thái hiển thị (để admin có thể duyệt trước khi hiện lên)
            $table->boolean('is_visible')->default(true);

            $table->timestamps();
        });

        // Bảng lưu ảnh thực tế của Review
        Schema::create('review_images', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('review_id')->constrained()->onDelete('cascade');
            $table->string('image');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('review_images');
        Schema::dropIfExists('reviews');
    }
};
