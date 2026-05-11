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
        Schema::create('amenities', function (Blueprint $table) {
            $table->ulid('id')->primary();

            $table->string('name');

            $table->string('icon')->nullable();

            $table->timestamps();
        });

        Schema::create('amenity_room_type', function (Blueprint $table) {
            $table->ulid('id')->primary();

            $table->foreignUlid('amenity_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignUlid('room_type_id')
                ->constrained()
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('amenities');
        Schema::dropIfExists('amenity_room_type');
    }
};
