<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('itineraries', function (Blueprint $table) {
            // Thêm cột thumbnail, để nullable phòng trường hợp lịch trình chưa có ảnh
            $table->string('thumbnail')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('itineraries', function (Blueprint $table) {
            $table->dropColumn('thumbnail');
        });
    }
};
