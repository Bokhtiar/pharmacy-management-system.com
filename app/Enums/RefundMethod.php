<?php

namespace App\Enums;

enum RefundMethod: string
{
    case Cash = 'CASH';
    case Bkash = 'BKASH';
    case Nagad = 'NAGAD';
    case CustomerCredit = 'CUSTOMER_CREDIT';
    case Exchange = 'EXCHANGE';
    case ExchangeWithCashBack = 'EXCHANGE_WITH_CASH_BACK';

    public function label(): string
    {
        return match ($this) {
            self::Bkash => 'bKash',
            self::CustomerCredit => 'Customer account (lowers due)',
            self::ExchangeWithCashBack => 'Exchange with cash back',
            default => ucfirst(strtolower($this->value)),
        };
    }

    /**
     * What a cashier can choose. Exchanges are set by the exchange workflow.
     *
     * @return list<self>
     */
    public static function refunds(): array
    {
        return [self::Cash, self::Bkash, self::Nagad, self::CustomerCredit];
    }
}
