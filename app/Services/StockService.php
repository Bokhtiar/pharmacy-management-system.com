<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\MedicineBatch;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use LogicException;

class StockService
{
    /**
     * Lock batches for the current transaction. Rows are always locked in id
     * order, so two transactions cannot deadlock on the same batches.
     *
     * @param  iterable<int>  $ids
     * @return Collection<int, MedicineBatch>
     */
    public function lock(iterable $ids): Collection
    {
        return MedicineBatch::with('medicine')->whereKey(collect($ids)->unique()->all())
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
    }

    /**
     * The only place where batch stock changes: the quantity and its ledger row
     * are always written together.
     */
    public function move(MedicineBatch $batch, StockMovementType $type, int $delta, Model $reference, int $userId): void
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Stock must be changed inside a database transaction.');
        }

        if ($delta === 0) {
            return;
        }

        $quantity = $batch->qty_available + $delta;

        if ($quantity < 0) {
            throw BusinessRuleException::because("Only {$batch->qty_available} base units of {$batch->medicine->label()} (batch {$batch->batch_number}) are in stock.", 'stock');
        }

        $batch->qty_available = $quantity;
        $batch->status = $this->statusFor($batch);
        $batch->save();

        $batch->movements()->create([
            'medicine_id' => $batch->medicine_id,
            'movement_type' => $type,
            'qty_delta_base' => $delta,
            'qty_after_base' => $quantity,
            'unit_cost_base' => $batch->purchase_price_base,
            'reference_type' => str($reference->getTable())->singular()->value(),
            'reference_id' => $reference->getKey(),
            'created_by' => $userId,
        ]);
    }

    private function statusFor(MedicineBatch $batch): BatchStatus
    {
        return match (true) {
            $batch->status === BatchStatus::Blocked => BatchStatus::Blocked,
            $batch->qty_available === 0 => BatchStatus::Depleted,
            $batch->isExpired() => BatchStatus::Expired,
            default => BatchStatus::Active,
        };
    }
}
