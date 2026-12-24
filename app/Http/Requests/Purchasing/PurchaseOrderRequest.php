<?php

namespace App\Http\Requests\Purchasing;

use App\Http\Requests\Concerns\ValidatesMedicineLines;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PurchaseOrderRequest extends FormRequest
{
    use ValidatesMedicineLines;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')->whereNull('deleted_at')],
            'expected_date' => ['nullable', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:1000'],
            ...$this->medicineLineRules(),
            'lines.*.qty_ordered' => ['required', 'integer', 'between:1,100000'],
            'lines.*.estimated_unit_price' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,99999999'],
        ];
    }
}
