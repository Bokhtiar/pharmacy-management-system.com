<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'purchase_return_id', 'medicine_id', 'batch_id', 'qty_base', 'unit_cost_base', 'line_total',
])]
class PurchaseReturnItem extends Model
{
    public $timestamps = false;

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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty_base' => 'integer',
            'unit_cost_base' => 'decimal:4',
            'line_total' => 'decimal:2',
        ];
    }
}
