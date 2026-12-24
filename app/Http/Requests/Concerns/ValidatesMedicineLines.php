<?php

namespace App\Http\Requests\Concerns;

use App\Models\MedicineUnit;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait ValidatesMedicineLines
{
    /**
     * @return array<string, list<mixed>>
     */
    protected function medicineLineRules(): array
    {
        return [
            'lines' => ['required', 'array', 'min:1', 'max:200'],
            'lines.*.medicine_id' => ['required', 'integer', Rule::exists('medicines', 'id')->whereNull('deleted_at')],
            'lines.*.unit_id' => ['required', 'integer'],
        ];
    }

    /**
     * Every line's unit must belong to its medicine.
     *
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $lines = collect($this->input('lines'));
                $owners = MedicineUnit::whereKey($lines->pluck('unit_id'))->pluck('medicine_id', 'id');

                if ($lines->contains(fn (array $line): bool => (int) $owners->get((int) $line['unit_id']) !== (int) $line['medicine_id'])) {
                    $validator->errors()->add('lines', 'A selected unit does not belong to its medicine.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return collect([
            'qty_ordered' => 'quantity', 'qty_in_unit' => 'quantity', 'bonus_qty_base' => 'bonus', 'batch_number' => 'batch number',
            'mfg_date' => 'manufacturing date', 'expiry_date' => 'expiry date', 'purchase_price_per_unit' => 'purchase price',
            'mrp_per_unit' => 'MRP', 'discount_amount' => 'line discount', 'tax_amount' => 'line VAT',
        ])->mapWithKeys(fn (string $name, string $field): array => ["lines.*.{$field}" => $name])->all();
    }
}
