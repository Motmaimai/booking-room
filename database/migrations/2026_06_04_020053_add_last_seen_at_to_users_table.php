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
            // Thêm cột last_seen_at vào sau cột updated_at (hoặc cột nào tùy bro)
            $table->timestamp('last_seen_at')->nullable()->after('updated_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Để sau này nếu cần rollback thì nó xóa cột này đi
            $table->dropColumn('last_seen_at');
        });
    }
};
