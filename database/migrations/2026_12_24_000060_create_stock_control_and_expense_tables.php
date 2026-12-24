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
        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained();
            $table->foreignId('batch_id')->constrained('medicine_batches');
            $table->enum('reason_type', ['DAMAGE', 'EXPIRED_WRITEOFF', 'LOST', 'OTHER']);
            $table->integer('qty_delta_base');
            $table->decimal('unit_cost_base', 12, 4);
            $table->decimal('loss_value', 12, 2);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('stock_audits', function (Blueprint $table) {
            $table->id();
            $table->string('audit_no', 40)->unique();
            $table->foreignId('rack_id')->nullable()->constrained();
            $table->enum('status', ['IN_PROGRESS', 'COMPLETED', 'CANCELLED']);
            $table->text('notes')->nullable();
            $table->foreignId('started_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();
        });

        Schema::create('stock_audit_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_audit_id')->constrained();
            $table->foreignId('medicine_id')->constrained();
            $table->foreignId('batch_id')->constrained('medicine_batches');
            $table->integer('system_qty_base');
            $table->integer('physical_qty_base');
            $table->integer('variance_base');
            $table->decimal('variance_value', 12, 2);
            $table->text('notes')->nullable();
        });

        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('expense_categories');
            $table->foreignId('shift_id')->nullable()->constrained('cash_register_shifts');
            $table->decimal('amount', 12, 2);
            $table->enum('payment_method', ['CASH', 'BANK', 'BKASH', 'NAGAD']);
            $table->date('expense_date')->index();
            $table->text('description');
            $table->string('receipt_url', 500)->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('created_at')->useCurrent();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE expenses ADD CONSTRAINT expenses_amount_check CHECK (amount > 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['expenses', 'expense_categories', 'stock_audit_items', 'stock_audits', 'stock_adjustments'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
