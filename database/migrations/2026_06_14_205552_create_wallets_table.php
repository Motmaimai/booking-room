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
        Schema::create('wallets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->onDelete('cascade'); // Chủ ví (Khách sạn hoặc Admin)
            $table->decimal('balance', 15, 2)->default(0); // Số dư khả dụng
            $table->decimal('frozen_balance', 15, 2)->default(0); // Tiền đang ký quỹ (chưa được rút)
            $table->string('currency')->default('VND');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
