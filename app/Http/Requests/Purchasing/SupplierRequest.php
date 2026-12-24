<?php

namespace App\Http\Requests\Purchasing;

use Illuminate\Foundation\Http\FormRequest;

class SupplierRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:1000'],
        ];

        // The opening balance is part of the ledger, so it can only be set once.
        if ($this->route('supplier') === null) {
            $rules['opening_balance'] = ['required', 'numeric', 'decimal:0,2', 'between:0,99999999'];
        }

        return $rules;
    }
}
