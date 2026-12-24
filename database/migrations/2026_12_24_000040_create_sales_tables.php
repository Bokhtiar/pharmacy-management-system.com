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
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no', 40)->unique();
            $table->foreignId('customer_id')->nullable()->constrained();
            $table->foreignId('prescription_id')->nullable()->constrained();
            $table->foreignId('shift_id')->index()->constrained('cash_register_shifts');
            $table->foreignId('cashier_id')->index()->constrained('users');
            $table->enum('status', ['HOLD', 'COMPLETED', 'PARTIAL_RETURN', 'RETURNED', 'VOID']);
            $table->decimal('subtotal', 12, 2);
            $table->decimal('item_discount_total', 12, 2)->default(0);
            $table->decimal('invoice_discount', 12, 2)->default(0);
            $table->decimal('tax_total', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('due_amount', 12, 2)->default(0);
            $table->decimal('change_amount', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('sold_at')->useCurrent()->index();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->index()->constrained();
            $table->foreignId('medicine_id')->index()->constrained();
            $table->foreignId('batch_id')->constrained('medicine_batches');
            $table->foreignId('unit_id')->constrained('medicine_units');
            $table->integer('qty_in_unit');
            $table->integer('qty_base');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('cost_price_base_snapshot', 12, 4);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('line_total', 12, 2);
        });

        Schema::create('sale_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->index()->constrained();
            $table->enum('payment_method', ['CASH', 'CARD', 'BKASH', 'NAGAD', 'BANK', 'EXCHANGE_CREDIT']);
            // The foreign key is added together with the sale_returns table.
            $table->unsignedBigInteger('sale_return_id')->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('transaction_ref', 100)->nullable();
            $table->timestamp('paid_at')->useCurrent()->index();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE sale_items ADD CONSTRAINT sale_items_qty_check CHECK (qty_in_unit > 0)');
            DB::statement('ALTER TABLE sale_payments ADD CONSTRAINT sale_payments_amount_check CHECK (amount > 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_payments');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
    }
};
