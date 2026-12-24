<?php

namespace App\Http\Requests\Customers;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PrescriptionRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'doctor_name' => ['nullable', 'string', 'max:120'],
            'hospital_name' => ['nullable', 'string', 'max:150'],
            'prescription_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
