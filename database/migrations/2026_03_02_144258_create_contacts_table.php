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
        Schema::create('contacts', function (Blueprint $table) {
            $table->ulid('id')->primary();

            $table->string('gender')->nullable();
            $table->string('full_name');
            $table->string('email');
            $table->string('phone')->nullable();

            $table->string('country')->nullable();
            $table->string('city')->nullable();
            $table->string('social_media')->nullable();

            $table->string('subject')->nullable();
            $table->text('special_requests')->nullable();

            $table->boolean('is_read')->default(false);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};
