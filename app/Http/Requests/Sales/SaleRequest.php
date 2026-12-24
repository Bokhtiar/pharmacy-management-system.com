<?php

namespace App\Http\Requests\Sales;

class SaleRequest extends CartRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [...self::cartRules(), ...self::paymentRules()];
    }
}
