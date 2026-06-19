<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Xóa bảng cũ để tạo lại với cấu trúc chuẩn
        Schema::dropIfExists('amenity_room_type');

        Schema::create('amenity_room_type', function (Blueprint $table) {
            $table->id();
            // Dùng khóa ngoại (foreign key) là ULID như các bảng khác
            $table->foreignUlid('amenity_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('room_type_id')->constrained()->cascadeOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amenity_room_type');
    }
};
