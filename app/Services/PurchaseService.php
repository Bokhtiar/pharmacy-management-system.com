<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\PurchaseStatus;
use App\Enums\StockMovementType;
use App\Enums\SupplierLedgerType;
use App\Exceptions\BusinessRuleException;
use App\Models\MedicineBatch;
use App\Models\MedicineUnit;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Support\DocumentNumber;
use App\Support\Money;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly SupplierService $supplierService,
    ) {}

    /**
     * Receive a supplier invoice into stock (SCHEMA.md, section 8A).
     *
     * @param  array<string, mixed>  $data
     */
    public function receive(array $data, User $actor): Purchase
    {
        return DB::transaction(function () use ($data, $actor): Purchase {
            $order = isset($data['purchase_order_id']) ? $this->lockOrder((int) $data['purchase_order_id'], (int) $data['supplier_id']) : null;
            $units = MedicineUnit::whereKey(array_column($data['lines'], 'unit_id'))->get()->keyBy('id');

            $lineTotals = array_map(fn (array $line): int => $this->lineTotal($line), $data['lines']);
            $subtotal = array_sum($lineTotals);
            $discount = Money::cents($data['discount_amount'] ?? 0);
            $tax = Money::cents($data['tax_amount'] ?? 0);
            $grandTotal = $subtotal - $discount + $tax;
            $paid = ($data['pay_full'] ?? false) ? $grandTotal : Money::cents($data['paid_amount'] ?? 0);

            if ($discount > $subtotal) {
                throw BusinessRuleException::because('The discount is more than the subtotal.', 'discount_amount');
            }

            if ($paid > $grandTotal) {
                throw BusinessRuleException::because('The paid amount is more than the total of '.Money::fromCents($grandTotal).'.', 'paid_amount');
            }

            $purchase = Purchase::create([
                'invoice_no' => $data['invoice_no'] ?? DocumentNumber::placeholder(),
                ...Arr::only($data, ['supplier_id', 'purchase_order_id', 'purchase_date', 'notes']),
                'subtotal' => Money::fromCents($subtotal),
                'discount_amount' => Money::fromCents($discount),
                'tax_amount' => Money::fromCents($tax),
                'grand_total' => Money::fromCents($grandTotal),
                'paid_amount' => Money::fromCents($paid),
                'due_amount' => Money::fromCents($grandTotal - $paid),
                'status' => PurchaseStatus::Completed,
                'created_by' => $actor->id,
            ]);

            // Stock entered without a supplier invoice still needs a number.
            if (! isset($data['invoice_no'])) {
                DocumentNumber::assign($purchase, 'invoice_no', 'STK-');
            }

            // What each line really costs after the invoice discount and tax.
            $lineCosts = Money::allocate($grandTotal, $lineTotals);

            foreach ($data['lines'] as $key => $line) {
                $this->receiveLine($purchase, $line, $units[$line['unit_id']], $lineTotals[$key], $lineCosts[$key], $actor);
            }

            $this->supplierService->record($purchase->supplier_id, SupplierLedgerType::Purchase, 0, $grandTotal, $actor->id, ['reference_id' => $purchase->id]);

            if ($paid > 0) {
                $this->supplierService->record($purchase->supplier_id, SupplierLedgerType::Payment, $paid, 0, $actor->id, [
                    ...$this->supplierService->paymentDetails($data, $actor),
                    'reference_id' => $purchase->id,
                ]);
            }

            if ($order !== null) {
                $this->updateOrder($order);
            }

            return $purchase;
        });
    }

    /**
     * @param  array<string, mixed>  $line
     */
    private function receiveLine(Purchase $purchase, array $line, MedicineUnit $unit, int $lineTotal, int $lineCost, User $actor): void
    {
        $quantity = (int) $line['qty_in_unit'];
        $bonus = (int) ($line['bonus_qty_base'] ?? 0);
        $total = $quantity * $unit->conversion_factor + $bonus;

        $batch = $this->upsertBatch($line, $total, $lineCost, Money::divide(Money::cents($line['mrp_per_unit']) * 100, $unit->conversion_factor));

        $purchase->items()->create([
            'medicine_id' => $unit->medicine_id,
            'batch_id' => $batch->id,
            'unit_id' => $unit->id,
            'qty_in_unit' => $quantity,
            'bonus_qty_base' => $bonus,
            'total_qty_base' => $total,
            'purchase_price_per_unit' => $line['purchase_price_per_unit'],
            'mrp_per_unit' => $line['mrp_per_unit'],
            'discount_amount' => $line['discount_amount'] ?? 0,
            'tax_amount' => $line['tax_amount'] ?? 0,
            'line_total' => Money::fromCents($lineTotal),
        ]);

        $this->stockService->move($batch, StockMovementType::Purchase, $total, $purchase, $actor->id);
    }

    /**
     * Find or create the batch. When stock of the same batch is bought again, its
     * cost becomes the weighted average, so the stock value stays correct.
     *
     * @param  array<string, mixed>  $line
     */
    private function upsertBatch(array $line, int $quantity, int $lineCost, int $mrpBase): MedicineBatch
    {
        $batch = MedicineBatch::where('medicine_id', $line['medicine_id'])->where('batch_number', $line['batch_number'])->lockForUpdate()->first();

        if ($batch === null) {
            return MedicineBatch::create([
                ...Arr::only($line, ['medicine_id', 'batch_number', 'mfg_date', 'expiry_date']),
                'purchase_price_base' => Money::fromUnits4(Money::divide($lineCost * 100, $quantity)),
                'mrp_base' => Money::fromUnits4($mrpBase),
                'qty_available' => 0,
                'status' => BatchStatus::Active,
            ]);
        }

        // The day may differ, because packs often show only the month.
        if (! $batch->expiry_date->isSameMonth(Carbon::parse($line['expiry_date']))) {
            throw BusinessRuleException::because("Batch {$batch->batch_number} already exists with expiry date {$batch->expiry_date->format('Y-m-d')}.", 'lines');
        }

        $oldValue = $batch->qty_available * Money::units4($batch->purchase_price_base);
        $batch->purchase_price_base = Money::fromUnits4(Money::divide($oldValue + $lineCost * 100, $batch->qty_available + $quantity));
        $batch->mrp_base = Money::fromUnits4($mrpBase);
        $batch->status = BatchStatus::Active;

        return $batch;
    }

    /**
     * @param  array<string, mixed>  $line
     */
    private function lineTotal(array $line): int
    {
        $gross = (int) $line['qty_in_unit'] * Money::cents($line['purchase_price_per_unit']);
        $discount = Money::cents($line['discount_amount'] ?? 0);

        if ($discount > $gross) {
            throw BusinessRuleException::because('A line discount is more than the line price.', 'lines');
        }

        return $gross - $discount + Money::cents($line['tax_amount'] ?? 0);
    }

    private function lockOrder(int $orderId, int $supplierId): PurchaseOrder
    {
        $order = PurchaseOrder::lockForUpdate()->findOrFail($orderId);

        if ($order->supplier_id !== $supplierId || ! in_array($order->status, [PurchaseOrderStatus::Sent, PurchaseOrderStatus::Partial], true)) {
            throw BusinessRuleException::because('This purchase order cannot be received.', 'purchase_order_id');
        }

        return $order;
    }

    /**
     * Received quantities are counted in base units, so an order for boxes can be
     * delivered in strips. Bonus pieces do not count as ordered stock.
     */
    private function updateOrder(PurchaseOrder $order): void
    {
        $received = PurchaseItem::whereIn('purchase_id', $order->purchases()->select('id'))
            ->selectRaw('medicine_id, SUM(total_qty_base - bonus_qty_base) AS qty')
            ->groupBy('medicine_id')->pluck('qty', 'medicine_id')->map(fn (string|int $quantity): int => (int) $quantity)->all();

        $items = $order->items()->with('unit')->orderBy('id')->get();

        foreach ($items as $index => $item) {
            $left = $received[$item->medicine_id] ?? 0;
            $isLast = ! $items->slice($index + 1)->contains('medicine_id', $item->medicine_id);
            $quantity = intdiv($left, $item->unit->conversion_factor);
            $item->update(['qty_received' => $isLast ? $quantity : min($quantity, $item->qty_ordered)]);
            $received[$item->medicine_id] = $left - $item->qty_received * $item->unit->conversion_factor;
        }

        $complete = $items->every(fn ($item): bool => $item->qty_received >= $item->qty_ordered);
        $order->update(['status' => $complete ? PurchaseOrderStatus::Received : PurchaseOrderStatus::Partial]);
    }
}
