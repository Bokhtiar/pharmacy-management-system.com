<?php

namespace App\Support;

use App\Enums\DosageForm;
use App\Models\Medicine;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Validation shared by the medicine form and the bulk import.
 */
final class MedicineRules
{
    /**
     * @return array<string, list<mixed>>
     */
    public static function fields(?Medicine $medicine = null): array
    {
        return [
            'brand_name' => ['required', 'string', 'max:180'],
            'generic_name' => ['required', 'string', 'max:255'],
            'strength' => ['required', 'string', 'max:80'],
            'dosage_form' => ['required', Rule::enum(DosageForm::class)],
            'barcode' => ['nullable', 'string', 'max:100', Rule::unique('medicines', 'barcode')->ignore($medicine)],
            'reorder_level_base' => ['required', 'integer', 'between:0,1000000'],
            'is_controlled_drug' => ['required', 'boolean'],
            'default_tax_percent' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,100'],
            'is_active' => ['required', 'boolean'],
            'units' => ['required', 'array', 'min:1', 'max:10'],
            'units.*.unit_name' => ['required', 'string', 'max:40'],
            'units.*.conversion_factor' => ['required', 'integer', 'between:1,1000000'],
        ];
    }

    /**
     * Exactly one unit may be the base unit (conversion 1), and names must differ.
     *
     * @param  array<array-key, array{unit_name: string, conversion_factor: int|string}>  $units
     * @return list<string>
     */
    public static function unitErrors(array $units): array
    {
        $errors = [];

        if (count(array_filter($units, fn (array $unit): bool => (int) $unit['conversion_factor'] === 1)) !== 1) {
            $errors[] = 'Exactly one unit must be the base unit with a conversion of 1.';
        }

        $names = array_map(fn (array $unit): string => Str::lower(trim($unit['unit_name'])), $units);

        if (count(array_unique($names)) !== count($names)) {
            $errors[] = 'Every unit needs a different name.';
        }

        return $errors;
    }
}
