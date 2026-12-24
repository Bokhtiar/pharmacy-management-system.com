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
        Schema::create('shop_settings', function (Blueprint $table) {
            // Single-row table: the id is always 1.
            $table->integer('id')->primary();
            $table->string('pharmacy_name', 150);
            $table->string('drug_license_no', 100);
            $table->string('phone', 30);
            $table->string('email', 150)->nullable();
            $table->text('address');
            $table->string('logo_url', 500)->nullable();
            $table->string('currency_symbol', 10)->default('৳');
            $table->decimal('default_tax_percent', 5, 2)->default(0);
            $table->string('invoice_prefix', 20)->default('INV-');
            $table->string('return_prefix', 20)->default('RET-');
            $table->string('po_prefix', 20)->default('PO-');
            $table->integer('receipt_width_mm')->default(80);
            $table->text('receipt_footer_note')->nullable();
            $table->integer('expiry_alert_days')->default(60);
            $table->boolean('allow_no_invoice_return')->default(true);
            $table->boolean('auto_backup_enabled')->default(true);
            $table->string('auto_backup_time', 10)->nullable()->default('02:00');
            $table->timestamp('updated_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shop_settings');
    }
};
