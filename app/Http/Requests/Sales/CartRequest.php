<?php

namespace App\Http\Requests\Sales;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CartRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return self::cartRules();
    }

    /**
     * @return array<string, list<mixed>>
     */
    public static function cartRules(): array
    {
        $money = ['numeric', 'decimal:0,2', 'between:0,99999999'];

        return [
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.medicine_id' => ['required', 'integer'],
            'lines.*.unit_id' => ['required', 'integer'],
            'lines.*.qty' => ['required', 'integer', 'between:1,100000'],
            'lines.*.discount_amount' => ['nullable', ...$money],
            'invoice_discount' => ['nullable', ...$money],
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'prescription_id' => ['nullable', 'integer', Rule::exists('prescriptions', 'id')],
            'held_sale_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    public static function paymentRules(): array
    {
        return [
            'payments' => ['present', 'array', 'max:10'],
            'payments.*.payment_method' => ['required', Rule::enum(PaymentMethod::class)->only(PaymentMethod::forCustomers())],
            'payments.*.amount' => ['required', 'numeric', 'decimal:0,2', 'between:0.01,99999999'],
            'payments.*.transaction_ref' => ['nullable', 'string', 'max:100'],
            'expected_total' => ['required', 'numeric', 'decimal:0,2'],
            'request_id' => ['required', 'uuid'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['lines' => 'cart', 'lines.*.qty' => 'quantity', 'lines.*.discount_amount' => 'line discount', 'payments.*.amount' => 'payment amount'];
    }
}
