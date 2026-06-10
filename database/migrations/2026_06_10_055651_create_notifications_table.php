<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            // Sử dụng ULID đồng bộ với cấu trúc Booking/RoomType của anh
            $table->ulid('id')->primary();

            // user_id để NULL nghĩa là thông báo toàn hệ thống (System BroadCast)
            $table->foreignUlid('user_id')
                ->nullable()
                ->comment('NULL = Toàn hệ thống, có ID = Riêng cho User đó')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('title')->comment('Tiêu đề thông báo');
            $table->text('content')->comment('Nội dung chi tiết');

            // Hỗ trợ icon (FontAwesome) và màu sắc động để ngoài giao diện hiển thị linh hoạt
            $table->string('icon')->default('fa-bell');
            $table->string('type')->default('info')->comment('info, success, warning, danger');

            // Trường mở rộng nếu anh muốn click thông báo nhảy đến link bất kỳ
            $table->string('action_url')->nullable()->comment('Đường dẫn khi click vào thông báo');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
