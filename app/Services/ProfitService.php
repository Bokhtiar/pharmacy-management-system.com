<?php

namespace App\Services;

use App\Enums\SaleStatus;
use App\Models\Expense;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\StockAdjustment;
use App\Support\Money;
use Carbon\CarbonInterface;

class ProfitService
{
    /**
     * Profit and loss for whole days, in cents (SCHEMA.md, section 8E). Costs come
     * from the snapshots taken at the sale, so later price changes do not matter.
     *
     * @return array{sales: int, returns: int, net_sales: int, cogs: int, returned_cogs: int, net_cogs: int, gross_profit: int, expenses: int, wastage: int, net_profit: int}
     */
    public function summary(CarbonInterface $from, CarbonInterface $to): array
    {
        $period = [$from->copy()->startOfDay(), $to->copy()->endOfDay()];

        $sales = Money::cents(Sale::whereIn('status', SaleStatus::sold())->whereBetween('sold_at', $period)->sum('grand_total'));
        $returns = Money::cents(SaleReturn::whereBetween('created_at', $period)->sum('total_return_value'));
        $cogs = Money::cents(SaleItem::whereHas('sale', fn ($query) => $query->whereIn('status', SaleStatus::sold())->whereBetween('sold_at', $period))
            ->selectRaw('SUM(qty_base * cost_price_base_snapshot) AS cost')->value('cost'));
        $returnedCogs = Money::cents(SaleReturnItem::where('restock', true)->whereHas('saleReturn', fn ($query) => $query->whereBetween('created_at', $period))
            ->selectRaw('SUM(qty_returned_base * cost_price_base_snapshot) AS cost')->value('cost'));
        $expenses = Money::cents(Expense::whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to)->sum('amount'));
        $wastage = Money::cents(StockAdjustment::whereBetween('created_at', $period)->sum('loss_value'));

        $grossProfit = $sales - $returns - ($cogs - $returnedCogs);

        return [
            'sales' => $sales,
            'returns' => $returns,
            'net_sales' => $sales - $returns,
            'cogs' => $cogs,
            'returned_cogs' => $returnedCogs,
            'net_cogs' => $cogs - $returnedCogs,
            'gross_profit' => $grossProfit,
            'expenses' => $expenses,
            'wastage' => $wastage,
            'net_profit' => $grossProfit - $expenses - $wastage,
        ];
    }
}
