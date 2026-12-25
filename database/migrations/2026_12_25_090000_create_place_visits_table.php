<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Con dấu "Tôi đã đến đây": người dùng đứng gần địa điểm (theo GPS) và đóng dấu vào sổ lưu bút của địa điểm đó.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('place_visits', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('place_id')->constrained()->cascadeOnDelete();
            $table->string('note', 280)->nullable();
            // Chỉ lưu khoảng cách tới địa điểm, không lưu tọa độ của người dùng
            $table->unsignedInteger('distance_m');
            $table->timestamps();

            $table->unique(['user_id', 'place_id']);
            $table->index(['place_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('place_visits');
    }
};
