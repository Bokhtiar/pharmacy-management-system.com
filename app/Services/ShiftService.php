<?php

namespace App\Services;

use App\Enums\CustomerLedgerType;
use App\Enums\PaymentMethod;
use App\Enums\RefundMethod;
use App\Enums\SaleStatus;
use App\Enums\ShiftStatus;
use App\Enums\SupplierLedgerType;
use App\Exceptions\BusinessRuleException;
use App\Models\CashRegisterShift;
use App\Models\CustomerLedgerEntry;
use App\Models\Expense;
use App\Models\SalePayment;
use App\Models\SaleReturn;
use App\Models\SupplierLedgerEntry;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class ShiftService
{
    public function current(User $user): ?CashRegisterShift
    {
        return CashRegisterShift::where('opened_by', $user->id)->where('status', ShiftStatus::Open)->first();
    }

    /**
     * Lock the user's open shift, so it cannot be closed while money is being
     * recorded on it. Call it inside a transaction.
     */
    public function requireOpen(User $user): CashRegisterShift
    {
        return CashRegisterShift::where('opened_by', $user->id)->where('status', ShiftStatus::Open)->lockForUpdate()->first()
            ?? throw BusinessRuleException::because('Open a cash shift first.', 'shift');
    }

    public function open(User $user, string $openingCash, ?string $notes): CashRegisterShift
    {
        return DB::transaction(function () use ($user, $openingCash, $notes): CashRegisterShift {
            // Locking the user stops two requests from opening a shift at the same time.
            User::lockForUpdate()->findOrFail($user->id);

            if ($this->current($user) !== null) {
                throw BusinessRuleException::because('You already have an open shift. Close it first.', 'shift');
            }

            return CashRegisterShift::create([
                'opened_by' => $user->id,
                'opened_at' => now(),
                'opening_cash' => $openingCash,
                'status' => ShiftStatus::Open,
                'notes' => $notes,
            ]);
        });
    }

    public function close(CashRegisterShift $shift, User $actor, string $actualCash, ?string $notes): CashRegisterShift
    {
        return DB::transaction(function () use ($shift, $actor, $actualCash, $notes): CashRegisterShift {
            $shift = CashRegisterShift::lockForUpdate()->findOrFail($shift->id);

            if ($shift->status !== ShiftStatus::Open) {
                throw BusinessRuleException::because('This shift is already closed.', 'shift');
            }

            $expected = $this->expectedCash($shift);
            $shift->update([
                'closed_by' => $actor->id,
                'closed_at' => now(),
                'expected_cash' => Money::fromCents($expected),
                'actual_cash' => $actualCash,
                'variance' => Money::fromCents(Money::cents($actualCash) - $expected),
                'status' => ShiftStatus::Closed,
                'notes' => $notes ?? $shift->notes,
            ]);

            return $shift;
        });
    }

    /**
     * Cash that should be in the drawer, in cents (SCHEMA.md, section 8D).
     */
    public function expectedCash(CashRegisterShift $shift): int
    {
        return array_sum($this->cashSummary($shift));
    }

    /**
     * Every part of the expected cash, in cents. Money going out is negative.
     *
     * @return array<string, int>
     */
    public function cashSummary(CashRegisterShift $shift): array
    {
        return [
            'Opening cash' => Money::cents($shift->opening_cash),
            'Cash sales' => Money::cents(SalePayment::where('payment_method', PaymentMethod::Cash)
                ->whereRelation('sale', fn ($query) => $query->where('shift_id', $shift->id)->whereIn('status', SaleStatus::sold()))->sum('amount')),
            'Due collected in cash' => Money::cents(CustomerLedgerEntry::where('shift_id', $shift->id)
                ->where('entry_type', CustomerLedgerType::PaymentReceived)->where('payment_method', PaymentMethod::Cash)->sum('credit')),
            'Refunded in cash' => -Money::cents(SaleReturn::where('shift_id', $shift->id)
                ->whereIn('refund_method', [RefundMethod::Cash, RefundMethod::ExchangeWithCashBack])->sum('cash_refunded')),
            'Expenses in cash' => -Money::cents(Expense::where('shift_id', $shift->id)->where('payment_method', PaymentMethod::Cash)->sum('amount')),
            'Paid to suppliers in cash' => -Money::cents(SupplierLedgerEntry::where('shift_id', $shift->id)
                ->where('entry_type', SupplierLedgerType::Payment)->where('payment_method', PaymentMethod::Cash)->sum('debit')),
        ];
    }
}
