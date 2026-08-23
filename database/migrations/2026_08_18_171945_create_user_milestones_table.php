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
        Schema::create('user_milestones', function (Blueprint $table) {
            $table->ulid('id')->primary();
            // Liên kết tới bảng users (cần đảm bảo bảng users dùng ulid làm primary key)
            $table->foreignUlid('user_id')->constrained()->onDelete('cascade');
            $table->integer('milestone');
            $table->timestamps();
            // Đảm bảo không trùng lặp mốc cho 1 user
            $table->unique(['user_id', 'milestone']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_milestones');
    }
};
