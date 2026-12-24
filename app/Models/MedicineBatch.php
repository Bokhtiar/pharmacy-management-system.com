<?php

namespace App\Models;

use App\Enums\BatchStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'medicine_id', 'batch_number', 'mfg_date', 'expiry_date', 'purchase_price_base', 'mrp_base', 'qty_available', 'status',
])]
class MedicineBatch extends Model
{
    /**
     * @return BelongsTo<Medicine, $this>
     */
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class)->withTrashed();
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'batch_id');
    }

    /**
     * Stock that may be sold today, earliest expiry first (FEFO).
     *
     * @param  Builder<$this>  $query
     */
    public function scopeSellable(Builder $query): void
    {
        $query->where('status', BatchStatus::Active)
            ->where('qty_available', '>', 0)
            ->whereDate('expiry_date', '>', today())
            ->orderBy('expiry_date')
            ->orderBy('id');
    }

    /**
     * A batch can no longer be sold on its expiry date.
     */
    public function isExpired(): bool
    {
        return $this->expiry_date->lessThanOrEqualTo(today());
    }

    /**
     * Expired or blocked medicine must never go back on the shelf.
     */
    public function canRestock(): bool
    {
        return $this->status !== BatchStatus::Blocked && ! $this->isExpired();
    }

    public function isSellable(): bool
    {
        return $this->status === BatchStatus::Active && $this->qty_available > 0 && ! $this->isExpired();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mfg_date' => 'date',
            'expiry_date' => 'date',
            'purchase_price_base' => 'decimal:4',
            'mrp_base' => 'decimal:4',
            'qty_available' => 'integer',
            'status' => BatchStatus::class,
        ];
    }
}
