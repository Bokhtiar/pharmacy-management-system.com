<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'sale_return_id', 'sale_item_id', 'medicine_id', 'batch_id', 'qty_returned_base', 'unit_refund_price_base', 'cost_price_base_snapshot', 'refund_amount', 'restock',
])]
class SaleReturnItem extends Model
{
    public $timestamps = false;

    /**
     * @return BelongsTo<SaleReturn, $this>
     */
    public function saleReturn(): BelongsTo
    {
        return $this->belongsTo(SaleReturn::class);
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty_returned_base' => 'integer',
            'unit_refund_price_base' => 'decimal:4',
            'cost_price_base_snapshot' => 'decimal:4',
            'refund_amount' => 'decimal:2',
            'restock' => 'boolean',
        ];
    }
}
