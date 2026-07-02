<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_type_prices', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('room_type_id')->constrained()->onDelete('cascade');
            $table->unsignedTinyInteger('day_of_week'); // 0-6
            $table->decimal('price', 15, 2);
            $table->timestamps();

            // Mỗi thứ trong tuần chỉ có 1 mức giá cho 1 loại phòng
            $table->unique(['room_type_id', 'day_of_week']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_prices');
    }
};
