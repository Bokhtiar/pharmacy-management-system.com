<?php

namespace App\Services;

use App\Enums\CustomerLedgerType;
use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Enums\ShiftStatus;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\CashRegisterShift;
use App\Models\MedicineBatch;
use App\Models\Prescription;
use App\Models\Sale;
use App\Models\User;
use App\Support\DocumentNumber;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class SaleService
{
    private const ATTEMPTS = 3;

    public function __construct(
        private readonly SalePricingService $pricingService,
        private readonly StockService $stockService,
        private readonly ShiftService $shiftService,
        private readonly CustomerService $customerService,
        private readonly ShopSettingService $shopSettingService,
        private readonly AuditService $auditService,
    ) {}

    /**
     * Sell a cart (SCHEMA.md, section 8B).
     *
     * @param  array<string, mixed>  $data
     */
    public function complete(array $data, User $actor): Sale
    {
        return DB::transaction(
            fn (): Sale => $this->sell($data, $actor, $this->shiftService->requireOpen($actor)),
            self::ATTEMPTS,
        );
    }

    /**
     * The sale itself, for callers that already have a transaction and a locked shift.
     *
     * @param  array<string, mixed>  $data
     * @param  int  $exchangeCredit  Cents from a return that may be used as payment.
     */
    public function sell(array $data, User $actor, CashRegisterShift $shift, ?int $saleReturnId = null, int $exchangeCredit = 0): Sale
    {
        $held = isset($data['held_sale_id']) ? $this->lockHeld((int) $data['held_sale_id']) : null;
        $cart = $this->pricingService->price($data['lines'], $data['invoice_discount'] ?? 0, lock: true);
        $total = $cart['grand_total'];

        if (isset($data['expected_total']) && Money::cents($data['expected_total']) !== $total) {
            throw BusinessRuleException::because('Prices or stock have changed. Check the new total of '.Money::fromCents($total).' and try again.', 'expected_total');
        }

        $this->pricingService->ensureDiscountAllowed($cart, $actor);
        $this->ensurePrescription($cart, $data);

        $credit = min($exchangeCredit, $total);
        [$payments, $paid, $change] = $this->settle($data['payments'] ?? [], $total - $credit);
        $due = $total - $credit - $paid;

        if ($due > 0 && empty($data['customer_id'])) {
            throw BusinessRuleException::because('Choose a customer to sell on credit, or take the full payment.', 'customer_id');
        }

        $sale = $held ?? new Sale(['invoice_no' => DocumentNumber::placeholder()]);
        $sale->fill([
            ...$this->header($data, $cart, $actor, $shift),
            'status' => SaleStatus::Completed,
            'paid_amount' => Money::fromCents($credit + $paid),
            'due_amount' => Money::fromCents($due),
            'change_amount' => Money::fromCents($change),
        ])->save();
        DocumentNumber::assign($sale, 'invoice_no', $this->shopSettingService->get()->invoice_prefix);

        $sale->items()->delete();

        foreach ($cart['rows'] as $row) {
            $this->addItem($sale, $row);
            $this->stockService->move($row['batch'], StockMovementType::Sale, -$row['qty_base'], $sale, $actor->id);
        }

        if ($credit > 0) {
            $sale->payments()->create([
                'payment_method' => PaymentMethod::ExchangeCredit,
                'sale_return_id' => $saleReturnId,
                'amount' => Money::fromCents($credit),
                'paid_at' => now(),
            ]);
        }

        foreach ($payments as $payment) {
            $sale->payments()->create([...$payment, 'paid_at' => now()]);
        }

        if ($due > 0) {
            $this->customerService->record($sale->customer_id, CustomerLedgerType::SaleDue, $due, 0, $actor->id, ['reference_id' => $sale->id]);
        }

        return $sale;
    }

    /**
     * Save a cart for later. Stock, payments and dues are not touched; the
     * batches are chosen again when the bill is completed.
     *
     * @param  array<string, mixed>  $data
     */
    public function hold(array $data, User $actor): Sale
    {
        return DB::transaction(function () use ($data, $actor): Sale {
            $shift = $this->shiftService->requireOpen($actor);
            $held = isset($data['held_sale_id']) ? $this->lockHeld((int) $data['held_sale_id']) : null;
            $cart = $this->pricingService->price($data['lines'], $data['invoice_discount'] ?? 0);

            $sale = $held ?? new Sale(['invoice_no' => DocumentNumber::placeholder()]);
            $sale->fill([
                ...$this->header($data, $cart, $actor, $shift),
                'status' => SaleStatus::Hold,
            ])->save();
            DocumentNumber::assign($sale, 'invoice_no', 'HOLD-');
            $sale->items()->delete();

            foreach ($cart['rows'] as $row) {
                $this->addItem($sale, $row);
            }

            return $sale;
        });
    }

    public function discardHeld(Sale $sale): void
    {
        DB::transaction(function () use ($sale): void {
            $sale = $this->lockHeld($sale->id);
            $sale->items()->delete();
            $sale->delete();
        });
    }

    /**
     * Cancel an invoice completely: stock, payments and due are all reversed.
     *
     * Only possible while its shift is open, because the cash of a closed shift
     * has already been counted. Later corrections are made as a return.
     */
    public function void(Sale $sale, string $reason, User $actor, ?string $ipAddress): void
    {
        DB::transaction(function () use ($sale, $reason, $actor, $ipAddress): void {
            $shift = CashRegisterShift::lockForUpdate()->findOrFail($sale->shift_id);
            $sale = Sale::lockForUpdate()->findOrFail($sale->id);

            if ($sale->status !== SaleStatus::Completed || $sale->payments()->where('payment_method', PaymentMethod::ExchangeCredit)->exists()) {
                throw BusinessRuleException::because('Only a completed sale without returns or exchanges can be voided.', 'void');
            }

            if ($shift->status !== ShiftStatus::Open) {
                throw BusinessRuleException::because('The shift of this sale is closed. Record a return instead.', 'void');
            }

            $items = $sale->items()->get();
            $batches = $this->stockService->lock($items->pluck('batch_id'));

            foreach ($items as $item) {
                $this->stockService->move($batches[$item->batch_id], StockMovementType::SaleReturn, $item->qty_base, $sale, $actor->id);
            }

            $due = Money::cents($sale->due_amount);

            if ($due > 0) {
                $this->customerService->record($sale->customer_id, CustomerLedgerType::Adjustment, 0, $due, $actor->id, ['reference_id' => $sale->id, 'notes' => "{$sale->invoice_no} voided"]);
            }

            $sale->update(['status' => SaleStatus::Void]);
            $this->auditService->logAudit(
                $actor->id, 'SALE_VOIDED', 'sales', $sale->id,
                ['status' => SaleStatus::Completed->value, 'invoice_no' => $sale->invoice_no, 'grand_total' => $sale->grand_total],
                ['status' => SaleStatus::Void->value, 'reason' => $reason], $ipAddress,
            );
        }, self::ATTEMPTS);
    }

    /**
     * Take change out of the cash payment, so payments never add up to more than the total.
     *
     * @param  list<array{payment_method: string, amount: string, transaction_ref?: string|null}>  $payments
     * @return array{list<array<string, mixed>>, int, int} The payments to save, the paid cents and the change in cents.
     */
    private function settle(array $payments, int $total): array
    {
        $change = max(0, array_sum(array_map(fn (array $payment): int => Money::cents($payment['amount']), $payments)) - $total);
        $left = $change;
        $rows = [];
        $paid = 0;

        foreach ($payments as $payment) {
            $method = PaymentMethod::from($payment['payment_method']);
            $amount = Money::cents($payment['amount']);

            if ($method === PaymentMethod::Cash) {
                $reduction = min($left, $amount);
                $amount -= $reduction;
                $left -= $reduction;
            }

            if ($amount > 0) {
                $paid += $amount;
                $rows[] = ['payment_method' => $method, 'amount' => Money::fromCents($amount), 'transaction_ref' => $payment['transaction_ref'] ?? null];
            }
        }

        if ($left > 0) {
            throw BusinessRuleException::because('Card and mobile payments are more than the total. Only cash can give change.', 'payments');
        }

        return [$rows, $paid, $change];
    }

    /**
     * @param  array<string, mixed>  $cart
     * @param  array<string, mixed>  $data
     */
    private function ensurePrescription(array $cart, array $data): void
    {
        if (! empty($data['prescription_id'])) {
            $owner = Prescription::findOrFail($data['prescription_id'])->customer_id;

            if ($owner !== null && $owner !== (int) ($data['customer_id'] ?? 0)) {
                throw BusinessRuleException::because('The prescription belongs to another customer.', 'prescription_id');
            }
        } elseif ($cart['has_controlled_drug']) {
            throw BusinessRuleException::because('A controlled drug needs a prescription.', 'prescription_id');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $cart
     * @return array<string, mixed>
     */
    private function header(array $data, array $cart, User $actor, CashRegisterShift $shift): array
    {
        return [
            'customer_id' => $data['customer_id'] ?? null,
            'prescription_id' => $data['prescription_id'] ?? null,
            'shift_id' => $shift->id,
            'cashier_id' => $actor->id,
            'subtotal' => Money::fromCents($cart['subtotal']),
            'item_discount_total' => Money::fromCents($cart['item_discount_total']),
            'invoice_discount' => Money::fromCents($cart['invoice_discount']),
            'tax_total' => Money::fromCents($cart['tax_total']),
            'grand_total' => Money::fromCents($cart['grand_total']),
            'notes' => $data['notes'] ?? null,
            'sold_at' => now(),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function addItem(Sale $sale, array $row): void
    {
        /** @var MedicineBatch $batch */
        $batch = $row['batch'];

        $sale->items()->create([
            'medicine_id' => $batch->medicine_id,
            'batch_id' => $batch->id,
            'unit_id' => $row['unit']->id,
            'qty_in_unit' => $row['qty'],
            'qty_base' => $row['qty_base'],
            'unit_price' => Money::fromCents($row['unit_price']),
            'cost_price_base_snapshot' => $batch->purchase_price_base,
            'discount_amount' => Money::fromCents($row['discount']),
            'tax_amount' => Money::fromCents($row['tax']),
            'line_total' => Money::fromCents($row['total']),
        ]);
    }

    private function lockHeld(int $id): Sale
    {
        return Sale::where('status', SaleStatus::Hold)->lockForUpdate()->find($id)
            ?? throw BusinessRuleException::because('This held bill has already been completed or deleted.', 'held_sale_id');
    }
}
