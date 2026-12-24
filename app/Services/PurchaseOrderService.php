<?php

namespace App\Services;

use App\Enums\PurchaseOrderStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Medicine;
use App\Models\PurchaseItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\User;
use App\Support\DocumentNumber;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class PurchaseOrderService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): PurchaseOrder
    {
        return DB::transaction(function () use ($data, $actor): PurchaseOrder {
            $order = PurchaseOrder::create([
                ...Arr::except($data, 'lines'),
                'po_number' => DocumentNumber::placeholder(),
                'status' => PurchaseOrderStatus::Draft,
                'created_by' => $actor->id,
            ]);
            DocumentNumber::assign($order, 'po_number', app(ShopSettingService::class)->get()->po_prefix);
            $this->saveLines($order, $data['lines']);

            return $order;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(PurchaseOrder $order, array $data): void
    {
        DB::transaction(function () use ($order, $data): void {
            $order = $this->lock($order, PurchaseOrderStatus::Draft);
            $order->update(Arr::except($data, 'lines'));
            $order->items()->delete();
            $this->saveLines($order, $data['lines']);
        });
    }

    public function markSent(PurchaseOrder $order): void
    {
        DB::transaction(fn () => $this->lock($order, PurchaseOrderStatus::Draft)->update(['status' => PurchaseOrderStatus::Sent]));
    }

    public function cancel(PurchaseOrder $order): void
    {
        DB::transaction(fn () => $this->lock($order, PurchaseOrderStatus::Draft, PurchaseOrderStatus::Sent)->update(['status' => PurchaseOrderStatus::Cancelled]));
    }

    /**
     * Draft an order for medicines at or below their reorder level that were last
     * bought from this supplier, or never bought at all. Enough is ordered to
     * reach twice the reorder level. Medicines already on an open order are skipped.
     */
    public function createFromLowStock(Supplier $supplier, User $actor): PurchaseOrder
    {
        $onOrder = PurchaseOrderItem::whereIn('purchase_order_id', PurchaseOrder::whereIn('status', [
            PurchaseOrderStatus::Draft, PurchaseOrderStatus::Sent, PurchaseOrderStatus::Partial,
        ])->select('id'))->pluck('medicine_id');

        $lines = Medicine::lowStock()->with('units')->whereNotIn('id', $onOrder)->orderBy('brand_name')->get()
            ->map(function (Medicine $medicine) use ($supplier): ?array {
                $last = PurchaseItem::with('purchase')->where('medicine_id', $medicine->id)->latest('id')->first();

                if ($last !== null && $last->purchase->supplier_id !== $supplier->id) {
                    return null;
                }

                $unit = $medicine->units->firstWhere('is_default_purchase_unit', true) ?? $medicine->units->first();
                $needed = max(1, 2 * $medicine->reorder_level_base - (int) $medicine->stock_base);

                return [
                    'medicine_id' => $medicine->id,
                    'unit_id' => $unit->id,
                    'qty_ordered' => (int) ceil($needed / $unit->conversion_factor),
                    'estimated_unit_price' => $last?->unit_id === $unit->id ? $last->purchase_price_per_unit : null,
                ];
            })->filter()->values()->all();

        if ($lines === []) {
            throw BusinessRuleException::because('No low-stock medicines to order from this supplier.', 'supplier_id');
        }

        return $this->create(['supplier_id' => $supplier->id, 'notes' => 'Generated from low stock', 'lines' => $lines], $actor);
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     */
    private function saveLines(PurchaseOrder $order, array $lines): void
    {
        foreach ($lines as $line) {
            $order->items()->create(Arr::only($line, ['medicine_id', 'unit_id', 'qty_ordered', 'estimated_unit_price']));
        }
    }

    private function lock(PurchaseOrder $order, PurchaseOrderStatus ...$allowed): PurchaseOrder
    {
        $order = PurchaseOrder::lockForUpdate()->findOrFail($order->id);

        if (! in_array($order->status, $allowed, true)) {
            throw BusinessRuleException::because("{$order->po_number} is {$order->status->value} and can no longer be changed.", 'status');
        }

        return $order;
    }
}
