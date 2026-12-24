<?php

namespace App\Http\Requests\Purchasing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PurchaseReturnRequest extends FormRequest
{
    /**
     * Batches left empty or at zero are not returned.
     */
    protected function prepareForValidation(): void
    {
        if (is_array($this->input('quantities'))) {
            $this->merge(['quantities' => array_filter($this->input('quantities'), fn (mixed $quantity): bool => ! in_array($quantity, [null, '', '0', 0], true))]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')],
            'purchase_id' => ['nullable', 'integer', Rule::exists('purchases', 'id')->where('supplier_id', $this->input('supplier_id'))],
            'reason' => ['required', 'string', 'max:1000'],
            'quantities' => ['required', 'array', 'max:200'],
            'quantities.*' => ['integer', 'between:1,10000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['quantities.required' => 'Enter a quantity for at least one batch.'];
    }
}
