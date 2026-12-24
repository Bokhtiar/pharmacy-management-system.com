<?php

namespace App\Http\Requests\Purchasing;

use App\Enums\PaymentMethod;
use App\Http\Requests\Concerns\ValidatesMedicineLines;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class PurchaseRequest extends FormRequest
{
    use ValidatesMedicineLines;

    /**
     * Packs usually show only the month of expiry ("2027-12"), which means the
     * last day of that month. A pack without a batch number gets one based on it.
     */
    protected function prepareForValidation(): void
    {
        if (! is_array($this->input('lines'))) {
            return;
        }

        $this->merge(['lines' => array_map(function (mixed $line): mixed {
            if (! is_array($line)) {
                return $line;
            }

            $expiry = $line['expiry_date'] ?? null;

            if (is_string($expiry) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $expiry) === 1) {
                $line['expiry_date'] = Carbon::createFromFormat('!Y-m', $expiry)->endOfMonth()->format('Y-m-d');
            }

            if (blank($line['batch_number'] ?? null) && is_string($line['expiry_date'] ?? null)) {
                $line['batch_number'] = 'EXP-'.substr($line['expiry_date'], 0, 7);
            }

            return $line;
        }, $this->input('lines'))]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $money = ['numeric', 'decimal:0,2', 'between:0,99999999'];

        return [
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')->whereNull('deleted_at')],
            'purchase_order_id' => ['nullable', 'integer', Rule::exists('purchase_orders', 'id')],
            'invoice_no' => ['nullable', 'string', 'max:60', Rule::unique('purchases')->where('supplier_id', $this->input('supplier_id'))],
            'purchase_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'discount_amount' => ['nullable', ...$money],
            'tax_amount' => ['nullable', ...$money],
            'paid_amount' => ['nullable', ...$money],
            'pay_full' => ['sometimes', 'boolean'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)->only(PaymentMethod::forSuppliers())],
            'from_drawer' => ['sometimes', 'boolean'],
            'transaction_ref' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            ...$this->medicineLineRules(),
            'lines.*.batch_number' => ['required', 'string', 'max:80'],
            'lines.*.mfg_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'lines.*.expiry_date' => ['required', 'date_format:Y-m-d', 'after:today'],
            'lines.*.qty_in_unit' => ['required', 'integer', 'between:1,100000'],
            'lines.*.bonus_qty_base' => ['nullable', 'integer', 'between:0,1000000'],
            'lines.*.purchase_price_per_unit' => ['required', ...$money],
            'lines.*.mrp_per_unit' => ['required', ...$money],
            'lines.*.discount_amount' => ['nullable', ...$money],
            'lines.*.tax_amount' => ['nullable', ...$money],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['invoice_no.unique' => 'This invoice number has already been entered for this supplier.'];
    }
}
