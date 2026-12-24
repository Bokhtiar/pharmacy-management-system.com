<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'purchase_id', 'medicine_id', 'batch_id', 'unit_id', 'qty_in_unit', 'bonus_qty_base', 'total_qty_base', 'purchase_price_per_unit', 'mrp_per_unit', 'discount_amount', 'tax_amount', 'line_total',
])]
class PurchaseItem extends Model
{
    public $timestamps = false;

    /**
     * @return BelongsTo<Purchase, $this>
     */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    /**
     * @return BelongsTo<Medicine, $this>
     */
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class)->withTrashed();
    }

    /**
     * @return BelongsTo<MedicineBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(MedicineBatch::class, 'batch_id');
    }

    /**
     * @return BelongsTo<MedicineUnit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(MedicineUnit::class, 'unit_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty_in_unit' => 'integer',
            'bonus_qty_base' => 'integer',
            'total_qty_base' => 'integer',
            'purchase_price_per_unit' => 'decimal:2',
            'mrp_per_unit' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }
}
