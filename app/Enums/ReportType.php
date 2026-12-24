<?php

namespace App\Enums;

/**
 * The value is used in the URL.
 */
enum ReportType: string
{
    case Sales = 'sales';
    case Profit = 'profit-and-loss';
    case Valuation = 'inventory-valuation';
    case TopSelling = 'top-selling';
    case DeadStock = 'dead-stock';
    case Wastage = 'expiry-and-wastage';
    case Dues = 'dues';
    case Payments = 'payment-reconciliation';

    public function label(): string
    {
        return match ($this) {
            self::Sales => 'Sales',
            self::Profit => 'Profit and loss',
            self::Valuation => 'Inventory valuation',
            self::TopSelling => 'Top-selling medicines',
            self::DeadStock => 'Slow-moving and dead stock',
            self::Wastage => 'Expiry and wastage loss',
            self::Dues => 'Customer and supplier dues',
            self::Payments => 'Payment reconciliation',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Sales => 'By invoice, date, cashier or payment method',
            self::Profit => 'Net sales, cost of goods, expenses and wastage',
            self::Valuation => 'Current stock at purchase cost and at MRP',
            self::TopSelling => 'Quantity and value sold, after returns',
            self::DeadStock => 'In stock but not sold in the last days',
            self::Wastage => 'Written-off, damaged and lost stock',
            self::Dues => 'What customers owe and what you owe suppliers',
            self::Payments => 'Money in and out for every payment method',
        };
    }

    /**
     * Valuation, dead stock and dues always show the situation right now.
     */
    public function hasDateRange(): bool
    {
        return ! in_array($this, [self::Valuation, self::DeadStock, self::Dues], true);
    }

    public function permission(): PermissionCode
    {
        return $this === self::Profit ? PermissionCode::ReportProfit : PermissionCode::ReportView;
    }
}
