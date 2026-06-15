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
        Schema::create('transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('booking_id')->nullable()->constrained();
            $table->foreignUuid('wallet_id')->constrained(); // Giao dịch thuộc về ví nào
            $table->decimal('amount', 15, 2);
            $table->decimal('fee', 15, 2)->default(0); // Phí 5% ghi nhận tại đây
            $table->string('type'); // deposit, payout, refund
            $table->string('status'); // pending, completed
            $table->string('reference_code')->nullable(); // Mã giao dịch cổng thanh toán
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
