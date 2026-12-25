<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bảng của Sanctum được tạo bằng morphs() (bigint) trong khi users.id là ULID,
 * nên MySQL không lưu được token đăng nhập của app mobile.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personal_access_tokens', function (Blueprint $table) {
            $table->ulid('tokenable_id')->change();
        });
    }

    /** Không đổi ngược về bigint: ULID đã lưu sẽ hỏng. */
    public function down(): void {}
};
