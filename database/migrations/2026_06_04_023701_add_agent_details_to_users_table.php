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
        Schema::table('users', function (Blueprint $table) {
            $table->string('ip_address')->nullable();
            $table->string('device_type')->nullable(); // Desktop, Phone, Tablet, Robot
            $table->string('browser_name')->nullable(); // Chrome, Safari, Firefox...
            $table->string('browser_version')->nullable(); // 122.0.0, 17.4...
            $table->string('platform_name')->nullable(); // Windows, OS X, Android, iOS...
            $table->string('platform_version')->nullable(); // 11, 10, 17_4...
            $table->string('device_model')->nullable(); // iPhone, Nexus, Asus... (nếu là mobile)
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            //
        });
    }
};
