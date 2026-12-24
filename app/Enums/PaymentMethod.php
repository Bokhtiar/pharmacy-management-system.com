<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'CASH';
    case Card = 'CARD';
    case Bkash = 'BKASH';
    case Nagad = 'NAGAD';
    case Bank = 'BANK';
    case Cheque = 'CHEQUE';
    case ExchangeCredit = 'EXCHANGE_CREDIT';

    public function label(): string
    {
        return match ($this) {
            self::Bkash => 'bKash',
            self::ExchangeCredit => 'Exchange credit',
            default => ucfirst(strtolower($this->value)),
        };
    }

    /**
     * @return list<self>
     */
    public static function forSuppliers(): array
    {
        return [self::Cash, self::Bank, self::Bkash, self::Nagad, self::Cheque];
    }

    /**
     * @return list<self>
     */
    public static function forCustomers(): array
    {
        return [self::Cash, self::Bkash, self::Nagad, self::Card, self::Bank];
    }

    /**
     * @return list<self>
     */
    public static function forExpenses(): array
    {
        return [self::Cash, self::Bank, self::Bkash, self::Nagad];
    }

    /**
     * @param  list<self>  $methods
     * @return array<string, string>
     */
    public static function options(array $methods): array
    {
        return array_combine(array_column($methods, 'value'), array_map(fn (self $method): string => $method->label(), $methods));
    }
}
