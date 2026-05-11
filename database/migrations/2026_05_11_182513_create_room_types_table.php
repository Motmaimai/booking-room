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
        Schema::create('room_types', function (Blueprint $table) {
            $table->ulid('id')->primary();

            $table->foreignUlid('hotel_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('name');

            $table->text('description')->nullable();

            $table->integer('max_adults')->default(2);
            $table->integer('max_children')->default(0);

            $table->integer('bedrooms')->default(1);
            $table->integer('beds')->default(1);
            $table->integer('bathrooms')->default(1);

            $table->decimal('base_price', 12, 2);

            $table->integer('quantity')->default(1);

            $table->float('room_size')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });

        Schema::create('room_type_images', function (Blueprint $table) {
            $table->ulid('id')->primary();

            $table->foreignUlid('room_type_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('image');

            $table->boolean('is_primary')->default(false);

            $table->integer('sort_order')->default(0);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('room_types');
        Schema::dropIfExists('room_type_images');
    }
};
