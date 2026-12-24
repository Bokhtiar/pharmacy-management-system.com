<?php

namespace App\Services;

use App\Enums\CustomerLedgerType;
use App\Enums\PermissionCode;
use App\Enums\RefundMethod;
use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\CashRegisterShift;
use App\Models\MedicineBatch;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\User;
use App\Support\DocumentNumber;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SaleReturnService
{
    private const ATTEMPTS = 3;

    public function __construct(
        private readonly SaleService $saleService,
        private readonly StockService $stockService,
        private readonly ShiftService $shiftService,
        private readonly CustomerService $customerService,
        private readonly ShopSettingService $shopSettingService,
        private readonly AuditService $auditService,
    ) {}

    /**
     * What was paid for every item, and how much of it can still come back.
     *
     * @return Collection<int, array{item: SaleItem, net: int, returned: int, remaining: int}> Keyed by sale item id; "net" is in cents.
     */
    public function returnable(Sale $sale): Collection
    {
        $items = $sale->items()->with(['medicine', 'batch', 'unit'])->withSum('returnItems as returned_base', 'qty_returned_base')->orderBy('id')->get()->keyBy('id');

        // The invoice discount belongs to all lines, so a refund never exceeds what was paid.
        $totals = $items->map(fn (SaleItem $item): int => Money::cents($item->line_total))->all();
        $discounts = Money::allocate(Money::cents($sale->invoice_discount), $totals);

        return $items->toBase()->map(fn (SaleItem $item, int $id): array => [
            'item' => $item,
            'net' => $totals[$id] - $discounts[$id],
            'returned' => (int) $item->returned_base,
            'remaining' => $item->qty_base - (int) $item->returned_base,
        ]);
    }

    /**
     * Return items of an invoice, as a refund or in exchange for other medicines
     * (SCHEMA.md, section 8C). Everything happens in one transaction.
     *
     * @param  array<string, mixed>  $data
     */
    public function returnFromInvoice(Sale $sale, array $data, User $actor): SaleReturn
    {
        return DB::transaction(function () use ($sale, $data, $actor): SaleReturn {
            $shift = $this->shiftService->requireOpen($actor);
            $sale = Sale::lockForUpdate()->findOrFail($sale->id);

            if (! in_array($sale->status, [SaleStatus::Completed, SaleStatus::PartialReturn], true)) {
                throw BusinessRuleException::because('Nothing on this invoice can be returned.', 'items');
            }

            $returnable = $this->returnable($sale);
            $rows = [];

            foreach ($data['items'] as $itemId => $input) {
                $line = $returnable->get($itemId) ?? throw BusinessRuleException::because('An item does not belong to this invoice.', 'items');
                $item = $line['item'];
                $quantity = (int) $input['qty'];

                if ($quantity > $line['remaining']) {
                    throw BusinessRuleException::because("Only {$line['remaining']} of {$item->medicine->label()} can still be returned.", 'items');
                }

                // Cumulative rounding: returning everything in parts gives back exactly what was paid.
                $refund = Money::divide($line['net'] * ($line['returned'] + $quantity), $item->qty_base) - Money::divide($line['net'] * $line['returned'], $item->qty_base);

                $rows[] = [
                    'sale_item_id' => $item->id,
                    'batch_id' => $item->batch_id,
                    'qty' => $quantity,
                    'unit_price' => Money::divide($line['net'] * 100, $item->qty_base),
                    'cost' => $item->cost_price_base_snapshot,
                    'refund' => $refund,
                    'restock' => (bool) $input['restock'],
                ];
            }

            $return = $this->record($rows, $data, $actor, $shift, $sale, null);

            $sold = $returnable->sum(fn (array $line): int => $line['item']->qty_base);
            $returned = $returnable->sum('returned') + array_sum(array_column($rows, 'qty'));
            $sale->update(['status' => $returned === $sold ? SaleStatus::Returned : SaleStatus::PartialReturn]);

            return $return;
        }, self::ATTEMPTS);
    }

    /**
     * Accept medicines without an invoice. A manager has to approve it.
     *
     * @param  array<string, mixed>  $data
     */
    public function returnWithoutInvoice(array $data, User $actor, ?string $ipAddress): SaleReturn
    {
        if (! $this->shopSettingService->get()->allow_no_invoice_return) {
            throw BusinessRuleException::because('Returns without an invoice are turned off in the shop settings.', 'items');
        }

        $approver = $this->approver($data, $actor);

        return DB::transaction(function () use ($data, $actor, $approver, $ipAddress): SaleReturn {
            $shift = $this->shiftService->requireOpen($actor);
            $batches = MedicineBatch::whereKey(array_keys($data['items']))->get()->keyBy('id');
            $rows = [];

            foreach ($data['items'] as $batchId => $input) {
                $batch = $batches->get($batchId) ?? throw BusinessRuleException::because('A batch was not found.', 'items');
                $price = Money::units4($input['unit_price']);

                if ($price > Money::units4($batch->mrp_base)) {
                    throw BusinessRuleException::because("The refund price of batch {$batch->batch_number} is more than its MRP of {$batch->mrp_base}.", 'items');
                }

                $rows[] = [
                    'sale_item_id' => null,
                    'batch_id' => $batch->id,
                    'qty' => (int) $input['qty'],
                    'unit_price' => $price,
                    'cost' => $batch->purchase_price_base,
                    'refund' => Money::divide((int) $input['qty'] * $price, 100),
                    'restock' => (bool) $input['restock'],
                ];
            }

            $return = $this->record($rows, $data, $actor, $shift, null, $approver);
            $this->auditService->logAudit($actor->id, 'RETURN_NO_INVOICE', 'sale_returns', $return->id, null, [
                'return_no' => $return->return_no,
                'total_return_value' => $return->total_return_value,
                'approved_by' => $approver->full_name,
                'reason' => $return->reason,
            ], $ipAddress);

            return $return;
        }, self::ATTEMPTS);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, mixed>  $data
     */
    private function record(array $rows, array $data, User $actor, CashRegisterShift $shift, ?Sale $sale, ?User $approver): SaleReturn
    {
        $total = array_sum(array_column($rows, 'refund'));
        $isExchange = ($data['mode'] ?? 'refund') === 'exchange';
        $method = $isExchange ? RefundMethod::Exchange : RefundMethod::from($data['refund_method']);
        $customerId = $data['customer_id'] ?? $sale?->customer_id;

        if ($method === RefundMethod::CustomerCredit && $customerId === null) {
            throw BusinessRuleException::because('Choose a customer to refund to their account.', 'refund_method');
        }

        $return = SaleReturn::create([
            'return_no' => DocumentNumber::placeholder(),
            'sale_id' => $sale?->id,
            'customer_id' => $customerId,
            'shift_id' => $shift->id,
            'refund_method' => $method,
            'total_return_value' => Money::fromCents($total),
            'cash_refunded' => Money::fromCents($isExchange || $method === RefundMethod::CustomerCredit ? 0 : $total),
            'reason' => $data['reason'] ?? null,
            'approved_by' => $approver?->id,
            'created_by' => $actor->id,
        ]);
        DocumentNumber::assign($return, 'return_no', $this->shopSettingService->get()->return_prefix);

        $this->saveItems($return, $rows, $actor);

        if ($method === RefundMethod::CustomerCredit) {
            $this->customerService->record($customerId, CustomerLedgerType::SaleReturnCredit, 0, $total, $actor->id, ['reference_id' => $return->id]);
        }

        if ($isExchange) {
            $this->exchange($return, $total, [...$data, 'customer_id' => $customerId], $actor, $shift);
        }

        return $return;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function saveItems(SaleReturn $return, array $rows, User $actor): void
    {
        $batches = $this->stockService->lock(array_column($rows, 'batch_id'));

        foreach ($rows as $row) {
            $batch = $batches[$row['batch_id']];

            if ($row['restock'] && ! $batch->canRestock()) {
                throw BusinessRuleException::because("Batch {$batch->batch_number} of {$batch->medicine->label()} is expired or blocked, so it cannot go back to stock.", 'items');
            }

            $return->items()->create([
                'sale_item_id' => $row['sale_item_id'],
                'medicine_id' => $batch->medicine_id,
                'batch_id' => $batch->id,
                'qty_returned_base' => $row['qty'],
                'unit_refund_price_base' => Money::fromUnits4($row['unit_price']),
                'cost_price_base_snapshot' => $row['cost'],
                'refund_amount' => Money::fromCents($row['refund']),
                'restock' => $row['restock'],
            ]);

            if ($row['restock']) {
                $this->stockService->move($batch, StockMovementType::SaleReturn, $row['qty'], $return, $actor->id);
            }
        }
    }

    /**
     * Use the return value to pay for a new invoice. What is left over is given
     * back in cash; what is missing is paid by the customer.
     *
     * @param  array<string, mixed>  $data
     */
    private function exchange(SaleReturn $return, int $total, array $data, User $actor, CashRegisterShift $shift): void
    {
        $sale = $this->saleService->sell($data, $actor, $shift, $return->id, $total);
        $applied = min($total, Money::cents($sale->grand_total));
        $cashBack = $total - $applied;

        $return->update([
            'exchange_sale_id' => $sale->id,
            'refund_method' => $cashBack > 0 ? RefundMethod::ExchangeWithCashBack : RefundMethod::Exchange,
            'exchange_applied_amount' => Money::fromCents($applied),
            'cash_refunded' => Money::fromCents($cashBack),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function approver(array $data, User $actor): User
    {
        if ($actor->hasPermission(PermissionCode::PosReturnNoInvoice)) {
            return $actor;
        }

        $approver = User::where('email', $data['approver_email'] ?? '')->where('is_active', true)->first();

        if ($approver === null || ! Hash::check($data['approver_password'] ?? '', $approver->password_hash) || ! $approver->hasPermission(PermissionCode::PosReturnNoInvoice)) {
            throw BusinessRuleException::because('A manager who may approve returns without an invoice has to enter their email and password.', 'approver_email');
        }

        return $approver;
    }
}
