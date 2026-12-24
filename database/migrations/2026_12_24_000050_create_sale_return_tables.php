<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sale_returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_no', 40)->unique();
            $table->foreignId('sale_id')->nullable()->constrained();
            $table->foreignId('exchange_sale_id')->nullable()->constrained('sales');
            $table->foreignId('customer_id')->nullable()->constrained();
            $table->foreignId('shift_id')->constrained('cash_register_shifts');
            $table->enum('refund_method', ['CASH', 'BKASH', 'NAGAD', 'CUSTOMER_CREDIT', 'EXCHANGE', 'EXCHANGE_WITH_CASH_BACK']);
            $table->decimal('total_return_value', 12, 2);
            $table->decimal('exchange_applied_amount', 12, 2)->default(0);
            $table->decimal('cash_refunded', 12, 2)->default(0);
            $table->text('reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('sale_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_return_id')->index()->constrained();
            $table->foreignId('sale_item_id')->nullable()->constrained();
            $table->foreignId('medicine_id')->constrained();
            $table->foreignId('batch_id')->constrained('medicine_batches');
            $table->integer('qty_returned_base');
            $table->decimal('unit_refund_price_base', 12, 4);
            $table->decimal('cost_price_base_snapshot', 12, 4);
            $table->decimal('refund_amount', 12, 2);
            $table->boolean('restock')->default(true);
        });

        Schema::table('sale_payments', function (Blueprint $table) {
            $table->foreign('sale_return_id')->references('id')->on('sale_returns');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE sale_return_items ADD CONSTRAINT sale_return_items_qty_check CHECK (qty_returned_base > 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sale_payments', function (Blueprint $table) {
            $table->dropForeign(['sale_return_id']);
        });
        Schema::dropIfExists('sale_return_items');
        Schema::dropIfExists('sale_returns');
    }
};
