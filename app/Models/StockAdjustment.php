<?php

namespace App\Models;

use App\Enums\AdjustmentReason;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'medicine_id', 'batch_id', 'reason_type', 'qty_delta_base', 'unit_cost_base', 'loss_value', 'notes', 'created_by', 'approved_by',
])]
class StockAdjustment extends Model
{
    public const UPDATED_AT = null;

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
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reason_type' => AdjustmentReason::class,
            'qty_delta_base' => 'integer',
            'unit_cost_base' => 'decimal:4',
            'loss_value' => 'decimal:2',
        ];
    }
}
