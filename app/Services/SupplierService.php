<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\SupplierLedgerType;
use App\Exceptions\BusinessRuleException;
use App\Models\Supplier;
use App\Models\SupplierLedgerEntry;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class SupplierService
{
    public function __construct(private readonly ShiftService $shiftService) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Supplier
    {
        return DB::transaction(function () use ($data, $actor): Supplier {
            $supplier = Supplier::create($data);
            $opening = Money::cents($supplier->opening_balance);

            if ($opening > 0) {
                $this->record($supplier->id, SupplierLedgerType::Opening, 0, $opening, $actor->id);
            }

            return $supplier;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function pay(Supplier $supplier, array $data, User $actor): SupplierLedgerEntry
    {
        return DB::transaction(function () use ($supplier, $data, $actor): SupplierLedgerEntry {
            $amount = Money::cents($data['amount']);
            $due = Money::cents(Supplier::lockForUpdate()->findOrFail($supplier->id)->current_due);

            if ($amount > $due) {
                throw BusinessRuleException::because('The payment is more than the current due of '.Money::fromCents($due).'.', 'amount');
            }

            return $this->record($supplier->id, SupplierLedgerType::Payment, $amount, 0, $actor->id, [
                ...$this->paymentDetails($data, $actor),
                'notes' => $data['notes'] ?? null,
            ]);
        });
    }

    /**
     * Cash taken from the drawer is linked to the open shift, so closing it adds up.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function paymentDetails(array $data, User $actor): array
    {
        $method = PaymentMethod::from($data['payment_method']);
        $fromDrawer = $method === PaymentMethod::Cash && ($data['from_drawer'] ?? false);

        return [
            'payment_method' => $method,
            'transaction_ref' => $data['transaction_ref'] ?? null,
            'shift_id' => $fromDrawer ? $this->shiftService->requireOpen($actor)->id : null,
        ];
    }

    /**
     * Add a ledger row and keep the supplier's balance in step. Amounts are in cents;
     * a debit lowers what we owe and a credit raises it. Call it inside a transaction.
     *
     * @param  array<string, mixed>  $details
     */
    public function record(int $supplierId, SupplierLedgerType $type, int $debit, int $credit, int $userId, array $details = []): SupplierLedgerEntry
    {
        $supplier = Supplier::withTrashed()->lockForUpdate()->findOrFail($supplierId);
        $balance = Money::fromCents(Money::cents($supplier->current_due) + $credit - $debit);
        $supplier->forceFill(['current_due' => $balance])->save();

        return $supplier->ledger()->create([
            'entry_type' => $type,
            'debit' => Money::fromCents($debit),
            'credit' => Money::fromCents($credit),
            'balance_after' => $balance,
            'created_by' => $userId,
            ...$details,
        ]);
    }
}
