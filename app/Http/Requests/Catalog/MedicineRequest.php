<?php

namespace App\Http\Requests\Catalog;

use App\Models\Medicine;
use App\Support\MedicineRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MedicineRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...MedicineRules::fields($this->medicine()),
            'manufacturer_id' => ['required', 'integer', Rule::exists('manufacturers', 'id')],
            'category_id' => ['required', 'integer', Rule::exists('medicine_categories', 'id')],
            'rack_id' => ['nullable', 'integer', Rule::exists('racks', 'id')],
            'units.*.id' => ['nullable', 'integer'],
            'default_sale_unit' => ['required', 'integer'],
            'default_purchase_unit' => ['required', 'integer'],
        ];
    }

    /**
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $units = $this->input('units');

                foreach (MedicineRules::unitErrors($units) as $message) {
                    $validator->errors()->add('units', $message);
                }

                foreach (['default_sale_unit', 'default_purchase_unit'] as $field) {
                    if (! array_key_exists($this->integer($field), $units)) {
                        $validator->errors()->add('units', 'Choose a default sale unit and a default purchase unit.');
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['units.*.unit_name' => 'unit name', 'units.*.conversion_factor' => 'conversion'];
    }

    private function medicine(): ?Medicine
    {
        return $this->route('medicine');
    }
}
