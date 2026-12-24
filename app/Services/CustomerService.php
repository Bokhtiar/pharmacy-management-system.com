<?php

namespace App\Services;

use App\Enums\CustomerLedgerType;
use App\Enums\PaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class CustomerService
{
    public function __construct(private readonly ShiftService $shiftService) {}

    /**
     * Collect all or part of a customer's due.
     *
     * @param  array<string, mixed>  $data
     */
    public function collect(Customer $customer, array $data, User $actor): CustomerLedgerEntry
    {
        return DB::transaction(function () use ($customer, $data, $actor): CustomerLedgerEntry {
            $method = PaymentMethod::from($data['payment_method']);
            $shift = $method === PaymentMethod::Cash ? $this->shiftService->requireOpen($actor) : null;
            $amount = Money::cents($data['amount']);
            $due = Money::cents(Customer::lockForUpdate()->findOrFail($customer->id)->current_due);

            if ($amount > $due) {
                throw BusinessRuleException::because('The payment is more than the current due of '.Money::fromCents($due).'.', 'amount');
            }

            return $this->record($customer->id, CustomerLedgerType::PaymentReceived, 0, $amount, $actor->id, [
                'payment_method' => $method,
                'shift_id' => $shift?->id,
                'transaction_ref' => $data['transaction_ref'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
        });
    }

    /**
     * Add a ledger row and keep the customer's due in step. Amounts are in cents;
     * a debit raises the due and a credit lowers it. A negative due means the
     * shop owes the customer. Call it inside a transaction.
     *
     * @param  array<string, mixed>  $details
     */
    public function record(int $customerId, CustomerLedgerType $type, int $debit, int $credit, int $userId, array $details = []): CustomerLedgerEntry
    {
        $customer = Customer::withTrashed()->lockForUpdate()->findOrFail($customerId);
        $balance = Money::fromCents(Money::cents($customer->current_due) + $debit - $credit);
        $customer->forceFill(['current_due' => $balance])->save();

        return $customer->ledger()->create([
            'entry_type' => $type,
            'debit' => Money::fromCents($debit),
            'credit' => Money::fromCents($credit),
            'balance_after' => $balance,
            'created_by' => $userId,
            ...$details,
        ]);
    }
}
