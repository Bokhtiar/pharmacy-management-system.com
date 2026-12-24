<?php

namespace App\Enums;

enum SaleStatus: string
{
    case Hold = 'HOLD';
    case Completed = 'COMPLETED';
    case PartialReturn = 'PARTIAL_RETURN';
    case Returned = 'RETURNED';
    case Void = 'VOID';

    /**
     * Statuses of invoices that count as sales in shifts and reports.
     *
     * @return list<self>
     */
    public static function sold(): array
    {
        return [self::Completed, self::PartialReturn, self::Returned];
    }

    public function label(): string
    {
        return ucfirst(strtolower(str_replace('_', ' ', $this->value)));
    }
}
