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
        Schema::create('itinerary_days', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('itinerary_id')->constrained()->onDelete('cascade');
            $table->integer('day_number'); // Ngày 1, Ngày 2...
            $table->string('title'); // Ví dụ: "Checkin đèo Mã Pí Lèng"
            $table->json('activities'); // Lưu mảng các điểm đến/ăn uống
            $table->text('note')->nullable(); // Ghi chú thêm
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('itinerary_days');
    }
};
