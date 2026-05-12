<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bảng Lượt thích
        Schema::create('place_likes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained()->onDelete('cascade');
            $table->foreignUlid('place_id')->constrained()->onDelete('cascade');
            $table->timestamps();
            $table->unique(['user_id', 'place_id']); // Mỗi người chỉ like 1 lần
        });

        // Bảng Bình luận
        Schema::create('place_comments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained()->onDelete('cascade');
            $table->foreignUlid('place_id')->constrained()->onDelete('cascade');
            $table->text('content');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('place_comments');
        Schema::dropIfExists('place_likes');
    }
};
