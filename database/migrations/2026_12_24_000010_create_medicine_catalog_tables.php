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
        Schema::create('manufacturers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('country', 80)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('medicine_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('racks', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('description', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('medicines', function (Blueprint $table) {
            $table->id();
            $table->string('brand_name', 180)->index();
            $table->string('generic_name', 255)->index();
            $table->string('strength', 80);
            $table->enum('dosage_form', ['TABLET', 'CAPSULE', 'SYRUP', 'INJECTION', 'CREAM', 'OINTMENT', 'DROPS', 'INHALER', 'SUPPOSITORY', 'POWDER', 'OTHER']);
            $table->string('barcode', 100)->nullable()->unique();
            $table->foreignId('manufacturer_id')->constrained();
            $table->foreignId('category_id')->constrained('medicine_categories');
            $table->foreignId('rack_id')->nullable()->constrained();
            $table->string('base_unit_name', 40);
            $table->integer('reorder_level_base')->default(20);
            $table->boolean('is_controlled_drug')->default(false);
            $table->decimal('default_tax_percent', 5, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();
            $table->softDeletes();
        });

        Schema::create('medicine_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained();
            $table->string('unit_name', 40);
            $table->integer('conversion_factor');
            $table->boolean('is_base_unit')->default(false);
            $table->boolean('is_default_sale_unit')->default(false);
            $table->boolean('is_default_purchase_unit')->default(false);
            $table->unique(['medicine_id', 'unit_name']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE medicine_units ADD CONSTRAINT medicine_units_factor_check CHECK (conversion_factor > 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medicine_units');
        Schema::dropIfExists('medicines');
        Schema::dropIfExists('racks');
        Schema::dropIfExists('medicine_categories');
        Schema::dropIfExists('manufacturers');
    }
};
