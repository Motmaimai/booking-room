<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {

            // Chi tiết tiền
            $table->decimal('gross_amount', 15, 2)
                ->nullable()
                ->after('amount');

            $table->decimal('fee_amount', 15, 2)
                ->default(0)
                ->after('gross_amount');

            $table->decimal('tax_amount', 15, 2)
                ->default(0)
                ->after('fee_amount');

            $table->decimal('net_amount', 15, 2)
                ->nullable()
                ->after('tax_amount');

            // Commission
            $table->decimal('commission_rate', 5, 2)
                ->default(0)
                ->after('net_amount');

            $table->decimal('commission_amount', 15, 2)
                ->default(0)
                ->after('commission_rate');

            // Thuế
            $table->decimal('vat_rate', 5, 2)
                ->default(0)
                ->after('commission_amount');

            $table->decimal('vat_amount', 15, 2)
                ->default(0)
                ->after('vat_rate');

            // Loại dòng tiền
            $table->enum('direction', ['in', 'out'])
                ->nullable()
                ->after('status');

            // Tiền tệ
            $table->string('currency', 10)
                ->default('VND')
                ->after('direction');

            // Phương thức thanh toán
            $table->string('payment_method')
                ->nullable()
                ->after('currency');

            // Mã giao dịch bên thứ 3
            $table->string('external_transaction_id')
                ->nullable()
                ->index()
                ->after('payment_method');

            // Liên kết giao dịch cha
            $table->ulid('parent_transaction_id')
                ->nullable()
                ->after('external_transaction_id');

            $table->foreign('parent_transaction_id')
                ->references('id')
                ->on('transactions')
                ->nullOnDelete();

            // Metadata
            $table->json('metadata')
                ->nullable()
                ->after('parent_transaction_id');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {

            $table->dropForeign(['parent_transaction_id']);

            $table->dropColumn([
                'gross_amount',
                'fee_amount',
                'tax_amount',
                'net_amount',

                'commission_rate',
                'commission_amount',

                'vat_rate',
                'vat_amount',

                'direction',
                'currency',
                'payment_method',
                'external_transaction_id',

                'parent_transaction_id',
                'metadata',
            ]);
        });
    }
};
