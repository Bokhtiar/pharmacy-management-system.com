<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Enums\SupplierLedgerType;
use App\Exceptions\BusinessRuleException;
use App\Models\MedicineBatch;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\User;
use App\Support\DocumentNumber;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class PurchaseReturnService
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly SupplierService $supplierService,
    ) {}

    /**
     * Send stock back to the supplier and lower what we owe them.
     *
     * @param  array{supplier_id: int, purchase_id?: int|null, reason: string, quantities: array<int, int>}  $data  Quantities are base units keyed by batch id.
     */
    public function create(array $data, User $actor): PurchaseReturn
    {
        return DB::transaction(function () use ($data, $actor): PurchaseReturn {
            $supplierId = (int) $data['supplier_id'];
            $purchaseId = isset($data['purchase_id']) ? (int) $data['purchase_id'] : null;
            $batches = $this->stockService->lock(array_keys($data['quantities']));

            $return = PurchaseReturn::create([
                'return_no' => DocumentNumber::placeholder(),
                'purchase_id' => $purchaseId,
                'supplier_id' => $supplierId,
                'total_amount' => 0,
                'reason' => $data['reason'],
                'created_by' => $actor->id,
            ]);
            $total = 0;

            foreach ($data['quantities'] as $batchId => $quantity) {
                $batch = $batches->get($batchId) ?? throw BusinessRuleException::because('A batch was not found.', 'quantities');
                $quantity = (int) $quantity;
                $this->ensureReturnable($batch, $quantity, $supplierId, $purchaseId);

                $amount = Money::divide($quantity * Money::units4($batch->purchase_price_base), 100);
                $total += $amount;

                $return->items()->create([
                    'medicine_id' => $batch->medicine_id,
                    'batch_id' => $batch->id,
                    'qty_base' => $quantity,
                    'unit_cost_base' => $batch->purchase_price_base,
                    'line_total' => Money::fromCents($amount),
                ]);
                $this->stockService->move($batch, StockMovementType::PurchaseReturn, -$quantity, $return, $actor->id);
            }

            $return->total_amount = Money::fromCents($total);
            DocumentNumber::assign($return, 'return_no', 'PRET-');
            $this->supplierService->record($supplierId, SupplierLedgerType::PurchaseReturn, $total, 0, $actor->id, ['reference_id' => $return->id]);

            return $return;
        });
    }

    /**
     * No more than was bought from this supplier (or on this invoice) can go back.
     */
    private function ensureReturnable(MedicineBatch $batch, int $quantity, int $supplierId, ?int $purchaseId): void
    {
        $bought = (int) PurchaseItem::where('batch_id', $batch->id)
            ->whereHas('purchase', fn ($query) => $query->where('supplier_id', $supplierId)->when($purchaseId, fn ($query) => $query->whereKey($purchaseId)))
            ->sum('total_qty_base');

        $returned = (int) PurchaseReturnItem::where('batch_id', $batch->id)
            ->whereIn('purchase_return_id', PurchaseReturn::where('supplier_id', $supplierId)->when($purchaseId, fn ($query) => $query->where('purchase_id', $purchaseId))->select('id'))
            ->sum('qty_base');

        if ($quantity > $bought - $returned) {
            throw BusinessRuleException::because('Only '.($bought - $returned)." base units of batch {$batch->batch_number} can still be returned to this supplier.", 'quantities');
        }
    }
}
