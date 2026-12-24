<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'stock_audit_id', 'medicine_id', 'batch_id', 'system_qty_base', 'physical_qty_base', 'variance_base', 'variance_value', 'notes',
])]
class StockAuditItem extends Model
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
            'system_qty_base' => 'integer',
            'physical_qty_base' => 'integer',
            'variance_base' => 'integer',
            'variance_value' => 'decimal:2',
        ];
    }
}
