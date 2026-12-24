<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Medicine;
use App\Models\MedicineUnit;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class MedicineService
{
    public function __construct(private readonly AuditService $auditService) {}

    /**
     * @param  array<string, mixed>  $data  Units are keyed by row; the default units are row keys.
     */
    public function create(array $data): Medicine
    {
        return DB::transaction(function () use ($data): Medicine {
            $medicine = Medicine::create($this->attributes($data));

            foreach ($this->unitRows($data) as $unit) {
                $medicine->units()->create(Arr::except($unit, 'id'));
            }

            return $medicine;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Medicine $medicine, array $data, User $actor, ?string $ipAddress): void
    {
        DB::transaction(function () use ($medicine, $data, $actor, $ipAddress): void {
            $before = $medicine->attributesToArray();
            $medicine->update($this->attributes($data));
            $this->syncUnits($medicine, $this->unitRows($data));

            $changed = array_values(array_diff(array_keys($medicine->getChanges()), ['updated_at']));

            if ($changed !== []) {
                $this->auditService->logAudit(
                    $actor->id, 'MEDICINE_UPDATED', 'medicines', $medicine->id,
                    Arr::only($before, $changed), Arr::only($medicine->attributesToArray(), $changed), $ipAddress,
                );
            }
        });
    }

    public function delete(Medicine $medicine, User $actor, ?string $ipAddress): void
    {
        DB::transaction(function () use ($medicine, $actor, $ipAddress): void {
            if ($medicine->batches()->where('qty_available', '>', 0)->exists()) {
                throw BusinessRuleException::because("{$medicine->label()} still has stock and cannot be deleted. Make it inactive instead.", 'delete');
            }

            $medicine->delete();
            $this->auditService->logAudit($actor->id, 'MEDICINE_DELETED', 'medicines', $medicine->id, ['name' => $medicine->label()], null, $ipAddress);
        });
    }

    /**
     * Stock and past invoices are stored in base units, so once a medicine has
     * been used its existing conversions must not change.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function syncUnits(Medicine $medicine, array $rows): void
    {
        $existing = $medicine->units()->get()->keyBy('id');
        $kept = array_filter(array_column($rows, 'id'));
        $inUse = $this->isInUse($medicine);

        foreach ($existing->except($kept) as $unit) {
            $inUse ? $this->refuseUnitChange($unit) : $unit->delete();
        }

        foreach ($rows as $row) {
            $unit = $existing->get($row['id']);

            if ($unit === null) {
                $medicine->units()->create(Arr::except($row, 'id'));

                continue;
            }

            if ($inUse && $unit->conversion_factor !== $row['conversion_factor']) {
                $this->refuseUnitChange($unit);
            }

            $unit->update(Arr::except($row, 'id'));
        }
    }

    private function isInUse(Medicine $medicine): bool
    {
        return $medicine->batches()->exists() || PurchaseOrderItem::where('medicine_id', $medicine->id)->exists();
    }

    private function refuseUnitChange(MedicineUnit $unit): never
    {
        throw BusinessRuleException::because("The unit {$unit->unit_name} is already used in stock, so it cannot be removed or given another conversion.", 'units');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        $base = Arr::first($data['units'], fn (array $unit): bool => (int) $unit['conversion_factor'] === 1);

        return [
            ...Arr::except($data, ['units', 'default_sale_unit', 'default_purchase_unit']),
            'base_unit_name' => $base['unit_name'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array<string, mixed>>
     */
    private function unitRows(array $data): array
    {
        $rows = [];

        foreach ($data['units'] as $key => $unit) {
            $rows[] = [
                'id' => (int) ($unit['id'] ?? 0),
                'unit_name' => $unit['unit_name'],
                'conversion_factor' => (int) $unit['conversion_factor'],
                'is_base_unit' => (int) $unit['conversion_factor'] === 1,
                'is_default_sale_unit' => (int) $data['default_sale_unit'] === $key,
                'is_default_purchase_unit' => (int) $data['default_purchase_unit'] === $key,
            ];
        }

        return $rows;
    }
}
