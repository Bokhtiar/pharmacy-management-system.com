<?php

namespace App\Services;

use App\Enums\StockAuditStatus;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\MedicineBatch;
use App\Models\StockAudit;
use App\Models\User;
use App\Support\DocumentNumber;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class StockAuditService
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly AuditService $auditService,
    ) {}

    /**
     * Start counting one rack, or the whole shop. Counts start equal to the
     * system quantity, so only differences have to be typed.
     */
    public function start(?int $rackId, ?string $notes, User $actor): StockAudit
    {
        return DB::transaction(function () use ($rackId, $notes, $actor): StockAudit {
            if (StockAudit::where('status', StockAuditStatus::InProgress)->lockForUpdate()->exists()) {
                throw BusinessRuleException::because('Another audit is still in progress. Complete or cancel it first.', 'rack_id');
            }

            $audit = StockAudit::create([
                'audit_no' => DocumentNumber::placeholder(),
                'rack_id' => $rackId,
                'status' => StockAuditStatus::InProgress,
                'notes' => $notes,
                'started_by' => $actor->id,
                'started_at' => now(),
            ]);
            DocumentNumber::assign($audit, 'audit_no', 'AUD-');

            $batches = MedicineBatch::where('qty_available', '>', 0)
                ->when($rackId !== null, fn ($query) => $query->whereRelation('medicine', 'rack_id', $rackId));

            if (! $batches->exists()) {
                throw BusinessRuleException::because('There is no stock to count here.', 'rack_id');
            }

            foreach ($batches->lazyById(500) as $batch) {
                $audit->items()->create([
                    'medicine_id' => $batch->medicine_id,
                    'batch_id' => $batch->id,
                    'system_qty_base' => $batch->qty_available,
                    'physical_qty_base' => $batch->qty_available,
                    'variance_base' => 0,
                    'variance_value' => 0,
                ]);
            }

            return $audit;
        });
    }

    /**
     * @param  array<int, int|string>  $counts  Counted base units keyed by audit item id.
     */
    public function saveCounts(StockAudit $audit, array $counts): void
    {
        DB::transaction(function () use ($audit, $counts): void {
            $audit = $this->lock($audit);

            foreach ($audit->items()->with('batch')->whereKey(array_keys($counts))->get() as $item) {
                $variance = (int) $counts[$item->id] - $item->system_qty_base;
                $item->update([
                    'physical_qty_base' => (int) $counts[$item->id],
                    'variance_base' => $variance,
                    'variance_value' => Money::fromCents(Money::divide($variance * Money::units4($item->batch->purchase_price_base), 100)),
                ]);
            }
        });
    }

    /**
     * Correct the stock by the counted difference. Because the difference is
     * applied, sales made after the count started stay correct.
     */
    public function approve(StockAudit $audit, User $actor, ?string $ipAddress): void
    {
        DB::transaction(function () use ($audit, $actor, $ipAddress): void {
            $audit = $this->lock($audit);
            $items = $audit->items()->where('variance_base', '!=', 0)->get();
            $batches = $this->stockService->lock($items->pluck('batch_id'));
            $value = 0;

            foreach ($items as $item) {
                $this->stockService->move($batches[$item->batch_id], StockMovementType::AuditCorrection, $item->variance_base, $audit, $actor->id);
                $value += Money::cents($item->variance_value);
            }

            $audit->update(['status' => StockAuditStatus::Completed, 'approved_by' => $actor->id, 'completed_at' => now()]);
            $this->auditService->logAudit($actor->id, 'AUDIT_APPROVED', 'stock_audits', $audit->id, null, [
                'audit_no' => $audit->audit_no,
                'corrected_batches' => $items->count(),
                'variance_value' => Money::fromCents($value),
            ], $ipAddress);
        });
    }

    public function cancel(StockAudit $audit): void
    {
        DB::transaction(fn () => $this->lock($audit)->update(['status' => StockAuditStatus::Cancelled, 'completed_at' => now()]));
    }

    private function lock(StockAudit $audit): StockAudit
    {
        $audit = StockAudit::lockForUpdate()->findOrFail($audit->id);

        if ($audit->status !== StockAuditStatus::InProgress) {
            throw BusinessRuleException::because('This audit is no longer in progress.', 'status');
        }

        return $audit;
    }
}
