<?php

namespace App\Support;

use App\Models\Medicine;
use App\Models\MedicineUnit;

/**
 * Data for the medicine line editor (public/js/line-items.js).
 */
final class LineItems
{
    /** Relations that medicine() reads. */
    public const RELATIONS = ['units', 'manufacturer', 'lastPurchaseItem.unit', 'lastPurchaseItem.purchase'];

    /**
     * @param  bool  $withCost  Include the last purchase prices. Only for users who may purchase.
     * @return array<string, mixed>
     */
    public static function medicine(Medicine $medicine, bool $withCost = false): array
    {
        $last = $withCost ? $medicine->lastPurchaseItem : null;

        return [
            'id' => $medicine->id,
            'label' => $medicine->label(),
            'generic_name' => $medicine->generic_name,
            'manufacturer' => $medicine->manufacturer->name,
            'units' => $medicine->units->map(fn (MedicineUnit $unit): array => [
                'id' => $unit->id,
                'name' => $unit->unit_name,
                'factor' => $unit->conversion_factor,
                'default_sale' => $unit->is_default_sale_unit,
                'default_purchase' => $unit->is_default_purchase_unit,
            ])->all(),
            // Per base unit, so the form can suggest a price for any unit.
            'last' => $last === null ? null : [
                'price' => (float) $last->purchase_price_per_unit / $last->unit->conversion_factor,
                'mrp' => (float) $last->mrp_per_unit / $last->unit->conversion_factor,
                'supplier_id' => $last->purchase->supplier_id,
            ],
        ];
    }

    /**
     * Add the medicine details to saved or old form lines.
     *
     * @param  iterable<array<string, mixed>>  $lines
     * @return list<array<string, mixed>>
     */
    public static function forForm(iterable $lines): array
    {
        $lines = collect($lines)->filter(fn (mixed $line): bool => is_array($line) && isset($line['medicine_id']));
        $medicines = Medicine::withTrashed()->with(['units', 'manufacturer'])->whereKey($lines->pluck('medicine_id'))->get()->keyBy('id');

        return $lines->filter(fn (array $line): bool => $medicines->has($line['medicine_id']))
            ->map(fn (array $line): array => [...$line, 'medicine' => self::medicine($medicines[$line['medicine_id']])])
            ->values()->all();
    }
}
