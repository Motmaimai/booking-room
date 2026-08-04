<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('places', function (Blueprint $table) {
            $table->foreignUuid('province_id')->nullable()->after('address')->constrained('provinces')->nullOnDelete();
            $table->dropColumn('city');
        });
    }

    public function down(): void
    {
        Schema::table('places', function (Blueprint $table) {
            $table->string('city')->nullable();
            $table->dropForeign(['province_id']);
            $table->dropColumn('province_id');
        });
    }
};
