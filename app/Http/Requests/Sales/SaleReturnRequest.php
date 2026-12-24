<?php

namespace App\Http\Requests\Sales;

use App\Enums\RefundMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaleReturnRequest extends FormRequest
{
    /**
     * Items without a quantity are not returned, and an empty extra payment is not a payment.
     */
    protected function prepareForValidation(): void
    {
        $isEmpty = fn (mixed $value): bool => is_scalar($value) || $value === null ? (float) $value === 0.0 : false;

        if (is_array($this->input('items'))) {
            $this->merge(['items' => array_filter($this->input('items'), fn (mixed $item): bool => is_array($item) && ! $isEmpty($item['qty'] ?? null))]);
        }

        if (is_array($this->input('payments'))) {
            $this->merge(['payments' => array_values(array_filter($this->input('payments'), fn (mixed $payment): bool => is_array($payment) && ! $isEmpty($payment['amount'] ?? null)))]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'mode' => ['required', Rule::in(['refund', 'exchange'])],
            'items' => ['required', 'array', 'max:100'],
            'items.*.qty' => ['required', 'integer', 'between:1,1000000'],
            'items.*.restock' => ['required', 'boolean'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'request_id' => ['required', 'uuid'],
        ];

        if ($this->route('sale') === null) {
            $rules['items.*.unit_price'] = ['required', 'numeric', 'decimal:0,4', 'between:0,99999999'];
            $rules['reason'] = ['required', 'string', 'max:1000'];
            $rules['approver_email'] = ['nullable', 'string', 'max:150'];
            $rules['approver_password'] = ['nullable', 'string'];
        }

        if ($this->input('mode') === 'exchange') {
            return [...CartRequest::cartRules(), ...CartRequest::paymentRules(), ...$rules, 'payments' => ['nullable', 'array', 'max:10']];
        }

        return [
            ...$rules,
            'refund_method' => ['required', Rule::enum(RefundMethod::class)->only(RefundMethod::refunds())],
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['items.required' => 'Enter a quantity for at least one item.', 'lines.required' => 'Add the medicines the customer takes instead.'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['items.*.qty' => 'returned quantity', 'items.*.unit_price' => 'refund price', 'lines.*.qty' => 'quantity', 'payments.*.amount' => 'payment amount', 'expected_total' => 'new medicines total'];
    }
}
