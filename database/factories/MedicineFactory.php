<?php

namespace Database\Factories;

use App\Enums\DosageForm;
use App\Models\Manufacturer;
use App\Models\Medicine;
use App\Models\MedicineCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Medicine>
 */
class MedicineFactory extends Factory
{
    /**
     * A tablet sold as Piece (1), Strip (10) and Box (100).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'brand_name' => fake()->unique()->lexify('Brand ??????'),
            'generic_name' => fake()->unique()->lexify('Generic ??????'),
            'strength' => '500mg',
            'dosage_form' => DosageForm::Tablet,
            'manufacturer_id' => fn () => Manufacturer::firstOrCreate(['name' => 'Test Pharma'])->id,
            'category_id' => fn () => MedicineCategory::firstOrCreate(['name' => 'Painkiller'])->id,
            'base_unit_name' => 'Piece',
            'reorder_level_base' => 20,
            'is_controlled_drug' => false,
            'is_active' => true,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Medicine $medicine): void {
            $medicine->units()->createMany([
                ['unit_name' => 'Piece', 'conversion_factor' => 1, 'is_base_unit' => true, 'is_default_sale_unit' => true],
                ['unit_name' => 'Strip', 'conversion_factor' => 10],
                ['unit_name' => 'Box', 'conversion_factor' => 100, 'is_default_purchase_unit' => true],
            ]);
        });
    }
}
