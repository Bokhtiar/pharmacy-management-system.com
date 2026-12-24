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
        Schema::create('medicine_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained();
            $table->string('batch_number', 80);
            $table->date('mfg_date')->nullable();
            $table->date('expiry_date')->index();
            $table->decimal('purchase_price_base', 12, 4);
            $table->decimal('mrp_base', 12, 4);
            $table->integer('qty_available');
            $table->enum('status', ['ACTIVE', 'EXPIRED', 'BLOCKED', 'DEPLETED']);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();
            $table->unique(['medicine_id', 'batch_number']);
            $table->index(['medicine_id', 'status', 'expiry_date']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->index()->constrained();
            $table->foreignId('batch_id')->index()->constrained('medicine_batches');
            $table->enum('movement_type', ['PURCHASE', 'SALE', 'SALE_RETURN', 'PURCHASE_RETURN', 'ADJUSTMENT_IN', 'ADJUSTMENT_OUT', 'EXPIRY_WRITEOFF', 'AUDIT_CORRECTION']);
            $table->integer('qty_delta_base');
            $table->integer('qty_after_base');
            $table->decimal('unit_cost_base', 12, 4);
            $table->string('reference_type', 50);
            $table->unsignedBigInteger('reference_id');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->index();
            $table->string('contact_person', 120)->nullable();
            $table->string('phone', 30);
            $table->string('email', 150)->nullable();
            $table->text('address')->nullable();
            $table->decimal('opening_balance', 12, 2)->default(0);
            $table->decimal('current_due', 12, 2)->default(0);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();
            $table->softDeletes();
        });

        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('po_number', 40)->unique();
            $table->foreignId('supplier_id')->constrained();
            $table->enum('status', ['DRAFT', 'SENT', 'PARTIAL', 'RECEIVED', 'CANCELLED']);
            $table->date('expected_date')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();
        });

        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained();
            $table->foreignId('medicine_id')->constrained();
            $table->foreignId('unit_id')->constrained('medicine_units');
            $table->integer('qty_ordered');
            $table->integer('qty_received')->default(0);
            $table->decimal('estimated_unit_price', 12, 2)->nullable();
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no', 60);
            $table->foreignId('supplier_id')->index()->constrained();
            $table->foreignId('purchase_order_id')->nullable()->constrained();
            $table->date('purchase_date')->index();
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('due_amount', 12, 2);
            $table->enum('status', ['COMPLETED', 'CANCELLED']);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['supplier_id', 'invoice_no']);
        });

        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->index()->constrained();
            $table->foreignId('medicine_id')->constrained();
            $table->foreignId('batch_id')->constrained('medicine_batches');
            $table->foreignId('unit_id')->constrained('medicine_units');
            $table->integer('qty_in_unit');
            $table->integer('bonus_qty_base')->default(0);
            $table->integer('total_qty_base');
            $table->decimal('purchase_price_per_unit', 12, 2);
            $table->decimal('mrp_per_unit', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('line_total', 12, 2);
        });

        Schema::create('purchase_returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_no', 40)->unique();
            $table->foreignId('purchase_id')->nullable()->constrained();
            $table->foreignId('supplier_id')->index()->constrained();
            $table->decimal('total_amount', 12, 2);
            $table->text('reason');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('purchase_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_return_id')->constrained();
            $table->foreignId('medicine_id')->constrained();
            $table->foreignId('batch_id')->constrained('medicine_batches');
            $table->integer('qty_base');
            $table->decimal('unit_cost_base', 12, 4);
            $table->decimal('line_total', 12, 2);
        });

        Schema::create('supplier_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->index()->constrained();
            $table->enum('entry_type', ['OPENING', 'PURCHASE', 'PAYMENT', 'PURCHASE_RETURN', 'ADJUSTMENT']);
            $table->decimal('debit', 12, 2)->default(0);
            $table->decimal('credit', 12, 2)->default(0);
            $table->decimal('balance_after', 12, 2);
            $table->enum('payment_method', ['CASH', 'BANK', 'BKASH', 'NAGAD', 'CHEQUE'])->nullable();
            // The foreign key is added together with the cash_register_shifts table.
            $table->unsignedBigInteger('shift_id')->nullable();
            $table->string('transaction_ref', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('created_at')->useCurrent()->index();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE medicine_batches ADD CONSTRAINT medicine_batches_qty_check CHECK (qty_available >= 0)');
            DB::statement('ALTER TABLE purchase_order_items ADD CONSTRAINT purchase_order_items_qty_check CHECK (qty_ordered > 0)');
            DB::statement('ALTER TABLE purchase_items ADD CONSTRAINT purchase_items_qty_check CHECK (qty_in_unit > 0)');
            DB::statement('ALTER TABLE purchase_return_items ADD CONSTRAINT purchase_return_items_qty_check CHECK (qty_base > 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['supplier_ledger', 'purchase_return_items', 'purchase_returns', 'purchase_items', 'purchases', 'purchase_order_items', 'purchase_orders', 'suppliers', 'stock_movements', 'medicine_batches'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
