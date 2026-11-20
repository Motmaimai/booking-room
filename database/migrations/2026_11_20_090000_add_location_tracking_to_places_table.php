<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Theo dõi nguồn gốc & trạng thái tọa độ của địa điểm (bản đồ trang chủ, geocoding, kiểm duyệt vị trí).
 * Chỉ thêm cột nullable / có mặc định — không thay đổi dữ liệu hiện có.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('places', function (Blueprint $table) {
            // user | admin | geocoded
            $table->string('location_source', 20)->nullable()->after('lng');
            // verified | auto | needs_review | failed — null: chưa kiểm tra
            $table->string('location_status', 20)->nullable()->after('location_source');
            // Ứng viên tọa độ chờ quản trị viên xác nhận (không dùng để hiển thị)
            $table->json('geocode_candidate')->nullable()->after('location_status');
            $table->unsignedTinyInteger('geocode_attempts')->default(0)->after('geocode_candidate');
            $table->timestamp('location_checked_at')->nullable()->after('geocode_attempts');

            $table->index(['is_published', 'lat', 'lng'], 'places_published_coordinates_index');
            $table->index('location_status');
        });
    }

    public function down(): void
    {
        Schema::table('places', function (Blueprint $table) {
            $table->dropIndex('places_published_coordinates_index');
            $table->dropIndex(['location_status']);
            $table->dropColumn(['location_source', 'location_status', 'geocode_candidate', 'geocode_attempts', 'location_checked_at']);
        });
    }
};
