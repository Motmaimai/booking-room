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
        Schema::table('bookings', function (Blueprint $table) {

            $table->decimal('subtotal', 15, 2)->default(0);

            $table->decimal('tax_amount', 15, 2)->default(0);

            $table->decimal('platform_fee', 15, 2)->default(0);

            $table->decimal('hotel_amount', 15, 2)->default(0);

            $table->timestamp('paid_at')->nullable();

            $table->timestamp('checked_in_at')->nullable();

            $table->timestamp('checked_out_at')->nullable();

            $table->timestamp('escrow_released_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            //
        });
    }
};
