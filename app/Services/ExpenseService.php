<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\ShiftStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\CashRegisterShift;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ExpenseService
{
    /**
     * Receipts are private files, like prescriptions.
     */
    public const DISK = 'local';

    private const AUDITED_FIELDS = ['category_id', 'amount', 'payment_method', 'expense_date', 'description', 'shift_id'];

    public function __construct(
        private readonly ShiftService $shiftService,
        private readonly AuditService $auditService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?UploadedFile $receipt, User $actor): Expense
    {
        return $this->withReceipt($receipt, fn (?string $path): Expense => DB::transaction(fn (): Expense => Expense::create([
            ...$this->attributes($data),
            'shift_id' => $this->paidFromDrawer($data) ? $this->shiftService->requireOpen($actor)->id : null,
            'receipt_url' => $path,
            'created_by' => $actor->id,
        ])));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Expense $expense, array $data, ?UploadedFile $receipt, User $actor, ?string $ipAddress): void
    {
        $oldReceipt = $expense->receipt_url;

        $this->withReceipt($receipt, fn (?string $path) => DB::transaction(function () use ($expense, $data, $path, $actor, $ipAddress): void {
            $this->ensureShiftIsOpen($expense);
            $before = Arr::only($expense->attributesToArray(), self::AUDITED_FIELDS);

            $expense->fill([
                ...$this->attributes($data),
                'shift_id' => $this->paidFromDrawer($data) ? ($expense->shift_id ?? $this->shiftService->requireOpen($actor)->id) : null,
                'receipt_url' => $path ?? $expense->receipt_url,
            ]);

            if ($expense->isDirty()) {
                $expense->save();
                $this->auditService->logAudit($actor->id, 'EXPENSE_UPDATED', 'expenses', $expense->id, $before, Arr::only($expense->attributesToArray(), self::AUDITED_FIELDS), $ipAddress);
            }
        }));

        if ($receipt !== null && $oldReceipt !== null) {
            Storage::disk(self::DISK)->delete($oldReceipt);
        }
    }

    public function delete(Expense $expense, User $actor, ?string $ipAddress): void
    {
        DB::transaction(function () use ($expense, $actor, $ipAddress): void {
            $this->ensureShiftIsOpen($expense);
            $expense->delete();
            $this->auditService->logAudit($actor->id, 'EXPENSE_DELETED', 'expenses', $expense->id, Arr::only($expense->attributesToArray(), self::AUDITED_FIELDS), null, $ipAddress);
        });

        if ($expense->receipt_url !== null) {
            Storage::disk(self::DISK)->delete($expense->receipt_url);
        }
    }

    /**
     * The cash of a closed shift has been counted, so its expenses are final.
     */
    private function ensureShiftIsOpen(Expense $expense): void
    {
        if ($expense->shift_id !== null && CashRegisterShift::lockForUpdate()->findOrFail($expense->shift_id)->status !== ShiftStatus::Open) {
            throw BusinessRuleException::because('This expense was paid from a shift that is already closed, so it cannot be changed.', 'shift');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function paidFromDrawer(array $data): bool
    {
        return $data['payment_method'] === PaymentMethod::Cash->value && ($data['from_drawer'] ?? false);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        return Arr::only($data, ['category_id', 'amount', 'payment_method', 'expense_date', 'description']);
    }

    /**
     * Store the receipt first and remove it again when saving the expense fails.
     *
     * @template T
     *
     * @param  callable(?string): T  $save
     * @return T
     */
    private function withReceipt(?UploadedFile $receipt, callable $save): mixed
    {
        $path = $receipt?->store('expense-receipts', self::DISK);

        if ($path === false) {
            throw new RuntimeException('The receipt could not be stored.');
        }

        try {
            return $save($path);
        } catch (Throwable $exception) {
            if ($path !== null) {
                Storage::disk(self::DISK)->delete($path);
            }

            throw $exception;
        }
    }
}
