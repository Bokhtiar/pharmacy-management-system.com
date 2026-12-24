<?php

namespace App\Http\Requests\Purchasing;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplierPaymentRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'between:0.01,99999999'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)->only(PaymentMethod::forSuppliers())],
            'from_drawer' => ['sometimes', 'boolean'],
            'transaction_ref' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
