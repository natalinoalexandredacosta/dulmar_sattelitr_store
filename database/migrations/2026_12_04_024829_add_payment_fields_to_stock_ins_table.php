<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_ins', function (Blueprint $table) {

            $table->string('payment_method', 30)
                ->nullable()
                ->after('notes');

            $table->foreignId('cash_transaction_id')
                ->nullable()
                ->after('payment_method')
                ->constrained('cash_transactions')
                ->restrictOnDelete();

            $table->decimal('purchase_amount', 15, 2)
                ->nullable()
                ->after('cash_transaction_id');

        });
    }

    public function down(): void
    {
        Schema::table('stock_ins', function (Blueprint $table) {

            $table->dropForeign(['cash_transaction_id']);

            $table->dropColumn([
                'payment_method',
                'cash_transaction_id',
                'purchase_amount',
            ]);

        });
    }
};