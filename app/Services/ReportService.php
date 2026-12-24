<?php

namespace App\Services;

use App\Enums\CustomerLedgerType;
use App\Enums\PaymentMethod;
use App\Enums\RefundMethod;
use App\Enums\ReportType;
use App\Enums\SaleStatus;
use App\Enums\SupplierLedgerType;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Expense;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\StockAdjustment;
use App\Models\Supplier;
use App\Models\SupplierLedgerEntry;
use App\Models\User;
use App\Support\Money;
use App\Support\Report;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class ReportService
{
    public function __construct(private readonly ProfitService $profitService) {}

    /**
     * @param  array{from: CarbonInterface, to: CarbonInterface, group: string, cashier_id: int|null, payment_method: string|null, days: int}  $filters
     */
    public function build(ReportType $type, array $filters): Report
    {
        return match ($type) {
            ReportType::Sales => $this->sales($filters),
            ReportType::Profit => $this->profit($filters['from'], $filters['to']),
            ReportType::Valuation => $this->valuation(),
            ReportType::TopSelling => $this->topSelling($filters['from'], $filters['to']),
            ReportType::DeadStock => $this->deadStock($filters['days']),
            ReportType::Wastage => $this->wastage($filters['from'], $filters['to']),
            ReportType::Dues => $this->dues(),
            ReportType::Payments => $this->payments($filters['from'], $filters['to']),
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function sales(array $filters): Report
    {
        $period = $this->period($filters['from'], $filters['to']);
        $query = Sale::whereIn('status', SaleStatus::sold())->whereBetween('sold_at', $period)
            ->when($filters['cashier_id'], fn ($query, $id) => $query->where('cashier_id', $id))
            ->when($filters['payment_method'], fn ($query, $method) => $query->whereRelation('payments', 'payment_method', $method));

        $totals = (clone $query)->selectRaw('COUNT(*) AS invoices, SUM(grand_total) AS total, SUM(due_amount) AS due')->toBase()->first();
        $summary = [
            'Invoices' => (int) $totals->invoices,
            'Total sales' => $this->money($totals->total),
            'Sold on credit' => $this->money($totals->due),
        ];

        if ($filters['cashier_id'] === null && $filters['payment_method'] === null) {
            $returns = SaleReturn::whereBetween('created_at', $period)->sum('total_return_value');
            $summary['Returns'] = $this->money($returns);
            $summary['Net sales'] = Money::fromCents(Money::cents($totals->total) - Money::cents($returns));
        }

        return match ($filters['group']) {
            'date' => $this->salesBy($query, 'Date', 'DATE(sold_at)', fn (string $date): string => $date, $summary),
            'cashier' => $this->salesByCashier($query, $summary),
            'payment_method' => $this->salesByPaymentMethod($query, $filters['payment_method'], $summary),
            default => new Report(
                ['Invoice' => false, 'Date' => false, 'Customer' => false, 'Cashier' => false, 'Status' => false, 'Total' => true, 'Paid' => true, 'Due' => true],
                $query->with(['customer', 'cashier'])->orderBy('id')->get()->map(fn (Sale $sale): array => [
                    $sale->invoice_no, $sale->sold_at->format('Y-m-d H:i'), $sale->customer?->full_name ?? 'Walk-in', $sale->cashier->full_name,
                    $sale->status->label(), $sale->grand_total, $sale->paid_amount, $sale->due_amount,
                ])->all(),
                $summary,
            ),
        };
    }

    /**
     * @param  Builder<Sale>  $query
     * @param  callable(string): string  $label
     * @param  array<string, string|int>  $summary
     */
    private function salesBy(Builder $query, string $heading, string $expression, callable $label, array $summary): Report
    {
        $rows = $query->selectRaw("{$expression} AS label, COUNT(*) AS invoices, SUM(grand_total) AS total, SUM(due_amount) AS due")
            ->groupByRaw($expression)->orderByRaw($expression)->toBase()->get();

        return new Report(
            [$heading => false, 'Invoices' => true, 'Total' => true, 'Due' => true],
            $rows->map(fn (object $row): array => [$label((string) $row->label), (int) $row->invoices, $this->money($row->total), $this->money($row->due)])->all(),
            $summary,
        );
    }

    /**
     * @param  Builder<Sale>  $query
     * @param  array<string, string|int>  $summary
     */
    private function salesByCashier(Builder $query, array $summary): Report
    {
        $names = User::withTrashed()->pluck('full_name', 'id');

        return $this->salesBy($query, 'Cashier', 'cashier_id', fn (string $id): string => $names[(int) $id], $summary);
    }

    /**
     * @param  Builder<Sale>  $query
     * @param  array<string, string|int>  $summary
     */
    private function salesByPaymentMethod(Builder $query, ?string $method, array $summary): Report
    {
        $rows = SalePayment::whereIn('sale_id', $query->select('id'))->when($method, fn ($query) => $query->where('payment_method', $method))
            ->selectRaw('payment_method, COUNT(DISTINCT sale_id) AS invoices, SUM(amount) AS total')
            ->groupBy('payment_method')->orderBy('payment_method')->toBase()->get();

        return new Report(
            ['Payment method' => false, 'Invoices' => true, 'Received' => true],
            $rows->map(fn (object $row): array => [PaymentMethod::from($row->payment_method)->label(), (int) $row->invoices, $this->money($row->total)])->all(),
            $summary,
        );
    }

    private function profit(CarbonInterface $from, CarbonInterface $to): Report
    {
        $profit = array_map(Money::fromCents(...), $this->profitService->summary($from, $to));

        return new Report(['Item' => false, 'Amount' => true], [
            ['Sales', $profit['sales']],
            ['Less returns', $profit['returns']],
            ['Net sales', $profit['net_sales']],
            ['Cost of goods sold', $profit['cogs']],
            ['Less cost of restocked returns', $profit['returned_cogs']],
            ['Net cost of goods sold', $profit['net_cogs']],
            ['Gross profit', $profit['gross_profit']],
            ['Less expenses', $profit['expenses']],
            ['Less wastage loss', $profit['wastage']],
            ['Net profit', $profit['net_profit']],
        ], ['Net sales' => $profit['net_sales'], 'Gross profit' => $profit['gross_profit'], 'Net profit' => $profit['net_profit']]);
    }

    private function valuation(): Report
    {
        $rows = MedicineBatch::where('qty_available', '>', 0)
            ->selectRaw('medicine_id, SUM(qty_available) AS qty, SUM(qty_available * purchase_price_base) AS cost, SUM(qty_available * mrp_base) AS mrp')
            ->groupBy('medicine_id')->toBase()->get()->keyBy('medicine_id');
        $medicines = Medicine::withTrashed()->whereKey($rows->keys())->orderBy('brand_name')->get();
        $expired = MedicineBatch::where('qty_available', '>', 0)->whereDate('expiry_date', '<=', today())->selectRaw('SUM(qty_available * purchase_price_base) AS cost')->value('cost');

        return new Report(
            ['Medicine' => false, 'Quantity' => true, 'Base unit' => false, 'Value at cost' => true, 'Value at MRP' => true],
            $medicines->map(fn (Medicine $medicine): array => [
                $medicine->label(), (int) $rows[$medicine->id]->qty, $medicine->base_unit_name, $this->money($rows[$medicine->id]->cost), $this->money($rows[$medicine->id]->mrp),
            ])->all(),
            [
                'Value at cost' => $this->money(MedicineBatch::selectRaw('SUM(qty_available * purchase_price_base) AS value')->value('value')),
                'Value at MRP' => $this->money(MedicineBatch::selectRaw('SUM(qty_available * mrp_base) AS value')->value('value')),
                'Expired stock at cost' => $this->money($expired),
            ],
        );
    }

    /**
     * Values follow the invoice lines; discounts on the whole invoice are not split over medicines.
     */
    private function topSelling(CarbonInterface $from, CarbonInterface $to): Report
    {
        $period = $this->period($from, $to);
        $sold = SaleItem::whereHas('sale', fn ($query) => $query->whereIn('status', SaleStatus::sold())->whereBetween('sold_at', $period))
            ->selectRaw('medicine_id, SUM(qty_base) AS qty, SUM(line_total) AS total')->groupBy('medicine_id')->toBase()->get()->keyBy('medicine_id');
        $returned = SaleReturnItem::whereHas('saleReturn', fn ($query) => $query->whereBetween('created_at', $period))
            ->selectRaw('medicine_id, SUM(qty_returned_base) AS qty, SUM(refund_amount) AS total')->groupBy('medicine_id')->toBase()->get()->keyBy('medicine_id');
        $medicines = Medicine::withTrashed()->whereKey($sold->keys()->merge($returned->keys())->unique())->get();

        $rows = $medicines->map(fn (Medicine $medicine): array => [
            $medicine->label(), $medicine->generic_name,
            (int) ($sold[$medicine->id]->qty ?? 0) - (int) ($returned[$medicine->id]->qty ?? 0), $medicine->base_unit_name,
            Money::fromCents(Money::cents($sold[$medicine->id]->total ?? 0) - Money::cents($returned[$medicine->id]->total ?? 0)),
        ])->sort(fn (array $a, array $b): int => [$b[2], $a[0]] <=> [$a[2], $b[0]])->values()->all();

        return new Report(['Medicine' => false, 'Generic' => false, 'Quantity' => true, 'Base unit' => false, 'Value' => true], $rows, ['Medicines sold' => count($rows)]);
    }

    private function deadStock(int $days): Report
    {
        $since = today()->subDays($days);
        $recent = SaleItem::whereHas('sale', fn ($query) => $query->whereIn('status', SaleStatus::sold())->where('sold_at', '>=', $since))->select('medicine_id');
        $lastSold = SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')->whereIn('sales.status', SaleStatus::sold())
            ->selectRaw('sale_items.medicine_id, MAX(sales.sold_at) AS sold_at')->groupBy('sale_items.medicine_id')->toBase()->pluck('sold_at', 'medicine_id');

        $medicines = Medicine::withSum('batches as total_stock', 'qty_available')->with(['batches' => fn ($query) => $query->where('qty_available', '>', 0)])
            ->whereNotIn('id', $recent)->whereHas('batches', fn ($query) => $query->where('qty_available', '>', 0))->orderBy('brand_name')->get();

        $value = 0;
        $rows = $medicines->map(function (Medicine $medicine) use ($lastSold, &$value): array {
            $cost = Money::divide($medicine->batches->sum(fn (MedicineBatch $batch): int => $batch->qty_available * Money::units4($batch->purchase_price_base)), 100);
            $value += $cost;

            return [$medicine->label(), (int) $medicine->total_stock, $medicine->base_unit_name, isset($lastSold[$medicine->id]) ? substr($lastSold[$medicine->id], 0, 10) : 'Never', Money::fromCents($cost)];
        })->all();

        return new Report(
            ['Medicine' => false, 'In stock' => true, 'Base unit' => false, 'Last sold' => false, 'Value at cost' => true],
            $rows,
            ['Medicines' => count($rows), 'Value at cost' => Money::fromCents($value)],
        );
    }

    private function wastage(CarbonInterface $from, CarbonInterface $to): Report
    {
        $adjustments = StockAdjustment::with(['medicine', 'batch', 'creator'])->whereBetween('created_at', $this->period($from, $to))->orderBy('id')->get();
        $summary = ['Total loss' => $this->sum($adjustments->pluck('loss_value')->all())];

        foreach ($adjustments->groupBy(fn (StockAdjustment $adjustment): string => $adjustment->reason_type->label()) as $reason => $group) {
            $summary[$reason] = $this->sum($group->pluck('loss_value')->all());
        }

        return new Report(
            ['Date' => false, 'Medicine' => false, 'Batch' => false, 'Expiry' => false, 'Reason' => false, 'Quantity' => true, 'Loss' => true, 'By' => false],
            $adjustments->map(fn (StockAdjustment $adjustment): array => [
                $adjustment->created_at->format('Y-m-d'), $adjustment->medicine->label(), $adjustment->batch->batch_number, $adjustment->batch->expiry_date->format('Y-m-d'),
                $adjustment->reason_type->label(), abs($adjustment->qty_delta_base), $adjustment->loss_value, $adjustment->creator->full_name,
            ])->all(),
            $summary,
        );
    }

    private function dues(): Report
    {
        $customers = Customer::withTrashed()->where('current_due', '!=', 0)->orderByDesc('current_due')->get();
        $suppliers = Supplier::withTrashed()->where('current_due', '!=', 0)->orderByDesc('current_due')->get();

        return new Report(
            ['Type' => false, 'Name' => false, 'Phone' => false, 'Due' => true],
            [
                ...$customers->map(fn (Customer $customer): array => ['Customer owes us', $customer->full_name, $customer->phone, $customer->current_due]),
                ...$suppliers->map(fn (Supplier $supplier): array => ['We owe supplier', $supplier->name, $supplier->phone, $supplier->current_due]),
            ],
            ['Customer receivable' => $this->sum($customers->pluck('current_due')->all()), 'Supplier payable' => $this->sum($suppliers->pluck('current_due')->all())],
        );
    }

    /**
     * Exchange credit is left out because no money moves.
     */
    private function payments(CarbonInterface $from, CarbonInterface $to): Report
    {
        $period = $this->period($from, $to);
        $byMethod = fn (Builder $query, string $column): array => $query->selectRaw("payment_method, SUM({$column}) AS total")->groupBy('payment_method')->toBase()->pluck('total', 'payment_method')->all();

        $sales = $byMethod(SalePayment::whereBetween('paid_at', $period)->whereHas('sale', fn ($query) => $query->whereIn('status', SaleStatus::sold())), 'amount');
        $collected = $byMethod(CustomerLedgerEntry::where('entry_type', CustomerLedgerType::PaymentReceived)->whereBetween('created_at', $period), 'credit');
        $suppliers = $byMethod(SupplierLedgerEntry::where('entry_type', SupplierLedgerType::Payment)->whereBetween('created_at', $period), 'debit');
        $expenses = $byMethod(Expense::whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to), 'amount');
        $refunds = [];

        foreach (SaleReturn::whereBetween('created_at', $period)->where('cash_refunded', '>', 0)->get() as $return) {
            $method = $return->refund_method === RefundMethod::ExchangeWithCashBack ? PaymentMethod::Cash->value : $return->refund_method->value;
            $refunds[$method] = ($refunds[$method] ?? 0) + Money::cents($return->cash_refunded);
        }

        $rows = [];
        $net = 0;

        foreach (PaymentMethod::cases() as $method) {
            if ($method === PaymentMethod::ExchangeCredit) {
                continue;
            }

            $in = [Money::cents($sales[$method->value] ?? 0), Money::cents($collected[$method->value] ?? 0)];
            $out = [$refunds[$method->value] ?? 0, Money::cents($expenses[$method->value] ?? 0), Money::cents($suppliers[$method->value] ?? 0)];
            $balance = array_sum($in) - array_sum($out);
            $net += $balance;
            $rows[] = [$method->label(), ...array_map(Money::fromCents(...), [...$in, ...$out, $balance])];
        }

        return new Report(
            ['Payment method' => false, 'Sales' => true, 'Due collected' => true, 'Refunds' => true, 'Expenses' => true, 'Suppliers' => true, 'Net' => true],
            $rows,
            ['Net inflow' => Money::fromCents($net)],
        );
    }

    /**
     * @return array{CarbonInterface, CarbonInterface}
     */
    private function period(CarbonInterface $from, CarbonInterface $to): array
    {
        return [$from->copy()->startOfDay(), $to->copy()->endOfDay()];
    }

    private function money(string|int|float|null $value): string
    {
        return Money::fromCents(Money::cents($value));
    }

    /**
     * @param  array<string>  $amounts
     */
    private function sum(array $amounts): string
    {
        return Money::fromCents(array_sum(array_map(Money::cents(...), $amounts)));
    }
}
