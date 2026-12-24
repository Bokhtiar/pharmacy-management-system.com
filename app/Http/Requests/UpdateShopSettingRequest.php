<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShopSettingRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'pharmacy_name' => ['required', 'string', 'max:150'],
            'drug_license_no' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'email', 'max:150'],
            'address' => ['required', 'string', 'max:1000'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'currency_symbol' => ['required', 'string', 'max:10'],
            'default_tax_percent' => ['required', 'numeric', 'decimal:0,2', 'between:0,100'],
            'invoice_prefix' => ['required', 'string', 'max:20'],
            'return_prefix' => ['required', 'string', 'max:20'],
            'po_prefix' => ['required', 'string', 'max:20'],
            'receipt_width_mm' => ['required', 'integer', Rule::in([58, 80])],
            'receipt_footer_note' => ['nullable', 'string', 'max:1000'],
            'expiry_alert_days' => ['required', 'integer', 'between:1,3650'],
            'allow_no_invoice_return' => ['required', 'boolean'],
            'auto_backup_enabled' => ['required', 'boolean'],
            'auto_backup_time' => ['nullable', 'required_if_accepted:auto_backup_enabled', 'date_format:H:i'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'drug_license_no' => 'drug license number',
            'default_tax_percent' => 'VAT',
            'po_prefix' => 'purchase order prefix',
            'receipt_width_mm' => 'receipt width',
        ];
    }
}
