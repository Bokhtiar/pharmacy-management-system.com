<?php

namespace App\Services;

use App\Enums\AdjustmentReason;
use App\Enums\BatchStatus;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\MedicineBatch;
use App\Models\StockAdjustment;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class StockAdjustmentService
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly AuditService $auditService,
    ) {}

    /**
     * Mark batches that reached their expiry date. Selling them is already
     * impossible; this keeps the status in the stock list correct.
     */
    public function markExpired(): int
    {
        return MedicineBatch::where('status', BatchStatus::Active)->where('qty_available', '>', 0)
            ->whereDate('expiry_date', '<=', today())->update(['status' => BatchStatus::Expired]);
    }

    public function remove(int $batchId, AdjustmentReason $reason, int $quantity, ?string $notes, User $actor, ?string $ipAddress): StockAdjustment
    {
        return DB::transaction(function () use ($batchId, $reason, $quantity, $notes, $actor, $ipAddress): StockAdjustment {
            $batch = $this->stockService->lock([$batchId])->get($batchId) ?? throw BusinessRuleException::because('The batch was not found.', 'batch_id');

            return $this->record($batch, $reason, $quantity, $notes, $actor, $ipAddress);
        });
    }

    /**
     * Write off everything that is left of expired batches: the given ones, or all.
     *
     * @param  list<int>|null  $batchIds
     * @return int The number of batches written off.
     */
    public function writeOffExpired(?array $batchIds, User $actor, ?string $ipAddress): int
    {
        return DB::transaction(function () use ($batchIds, $actor, $ipAddress): int {
            $ids = MedicineBatch::where('qty_available', '>', 0)->whereDate('expiry_date', '<=', today())
                ->when($batchIds !== null, fn ($query) => $query->whereKey($batchIds))->pluck('id');
            $batches = $this->stockService->lock($ids)->where('qty_available', '>', 0);

            foreach ($batches as $batch) {
                $this->record($batch, AdjustmentReason::ExpiredWriteoff, $batch->qty_available, null, $actor, $ipAddress);
            }

            return $batches->count();
        });
    }

    private function record(MedicineBatch $batch, AdjustmentReason $reason, int $quantity, ?string $notes, User $actor, ?string $ipAddress): StockAdjustment
    {
        $isWriteOff = $reason === AdjustmentReason::ExpiredWriteoff;

        if ($isWriteOff && ! $batch->isExpired()) {
            throw BusinessRuleException::because('This batch has not expired yet. Choose another reason.', 'reason_type');
        }

        $before = $batch->qty_available;
        $adjustment = StockAdjustment::create([
            'medicine_id' => $batch->medicine_id,
            'batch_id' => $batch->id,
            'reason_type' => $reason,
            'qty_delta_base' => -$quantity,
            'unit_cost_base' => $batch->purchase_price_base,
            'loss_value' => Money::fromCents(Money::divide($quantity * Money::units4($batch->purchase_price_base), 100)),
            'notes' => $notes,
            'created_by' => $actor->id,
        ]);

        $this->stockService->move($batch, $isWriteOff ? StockMovementType::ExpiryWriteoff : StockMovementType::AdjustmentOut, -$quantity, $adjustment, $actor->id);
        $this->auditService->logAudit(
            $actor->id, 'STOCK_ADJUSTED', 'medicine_batches', $batch->id,
            ['qty_available' => $before], ['qty_available' => $batch->qty_available, 'reason' => $reason->value, 'loss_value' => $adjustment->loss_value], $ipAddress,
        );

        return $adjustment;
    }
}
