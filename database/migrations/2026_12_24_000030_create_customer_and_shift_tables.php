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
        Schema::create('cash_register_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opened_by')->constrained('users');
            $table->foreignId('closed_by')->nullable()->constrained('users');
            $table->timestamp('opened_at')->useCurrent()->index();
            $table->timestamp('closed_at')->nullable();
            $table->decimal('opening_cash', 12, 2);
            $table->decimal('expected_cash', 12, 2)->nullable();
            $table->decimal('actual_cash', 12, 2)->nullable();
            $table->decimal('variance', 12, 2)->nullable();
            $table->enum('status', ['OPEN', 'CLOSED']);
            $table->text('notes')->nullable();
        });

        Schema::table('supplier_ledger', function (Blueprint $table) {
            $table->foreign('shift_id')->references('id')->on('cash_register_shifts');
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 120);
            $table->string('phone', 30)->unique();
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->decimal('current_due', 12, 2)->default(0);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();
            $table->softDeletes();
        });

        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained();
            $table->string('doctor_name', 120)->nullable();
            $table->string('hospital_name', 150)->nullable();
            $table->date('prescription_date')->nullable();
            $table->string('file_url', 500);
            $table->text('notes')->nullable();
            $table->foreignId('uploaded_by')->constrained('users');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('customer_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->index()->constrained();
            $table->enum('entry_type', ['SALE_DUE', 'PAYMENT_RECEIVED', 'SALE_RETURN_CREDIT', 'ADJUSTMENT']);
            $table->decimal('debit', 12, 2)->default(0);
            $table->decimal('credit', 12, 2)->default(0);
            $table->decimal('balance_after', 12, 2);
            $table->enum('payment_method', ['CASH', 'CARD', 'BKASH', 'NAGAD', 'BANK'])->nullable();
            $table->foreignId('shift_id')->nullable()->constrained('cash_register_shifts');
            $table->string('transaction_ref', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_ledger');
        Schema::dropIfExists('prescriptions');
        Schema::dropIfExists('customers');
        Schema::table('supplier_ledger', function (Blueprint $table) {
            $table->dropForeign(['shift_id']);
        });
        Schema::dropIfExists('cash_register_shifts');
    }
};
